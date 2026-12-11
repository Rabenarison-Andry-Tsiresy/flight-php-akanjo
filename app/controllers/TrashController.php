<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\Helpers\ProductImageUpload;
use app\models\AuditLog;
use app\models\Product;
use app\models\Trash;
use Flight;
use flight\Engine;
use PDOException;
use Throwable;

class TrashController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireRole(['administrateur']);

		$type = $_GET['type'] ?? '';
		$type = is_string($type) && in_array($type, Trash::TYPES, true) ? $type : '';
		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$page = $requestedPage === false ? 1 : $requestedPage;
		$results = Trash::paginate($type === '' ? null : $type, $page);
		$totalPages = $results['pages'];
		$page = min($page, $totalPages);
		if ($page !== $requestedPage) {
			$results = Trash::paginate($type === '' ? null : $type, $page);
		}

		$this->app->render('trash', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'type' => $type,
			'items' => $results['items'],
			'page' => $page,
			'totalPages' => $totalPages,
			'total' => $results['total'],
		]);
	}

	public function restore(string $type, string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$entityId = $this->readId($id);
		if (!in_array($type, Trash::TYPES, true) || $entityId === null) {
			Flash::set('error', 'L’élément à restaurer est invalide.');
			$this->redirect();
			return;
		}

		if (!$this->recordChange(
			static fn(): bool => Trash::restore($type, $entityId),
			'entity_restored',
			$type,
			$entityId,
			['deletion' => 'restored']
		)) {
			Flash::set('error', 'Cet élément est introuvable ou déjà actif.');
			$this->redirect();
			return;
		}

		Flash::set('success', 'L’élément a été restauré. Les autres données liées restent inchangées.');
		$this->redirect();
	}

	public function permanentlyDelete(string $type, string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$entityId = $this->readId($id);
		if (!in_array($type, Trash::TYPES, true) || $entityId === null) {
			Flash::set('error', 'L’élément à supprimer est invalide.');
			$this->redirect();
			return;
		}

		try {
			$imagePath = $type === 'product' ? Trash::deletedProductImagePath($entityId) : null;
			$deleted = $this->recordChange(
				static fn(): bool => Trash::permanentlyDelete($type, $entityId),
				'entity_permanently_deleted',
				$type,
				$entityId,
				['deletion' => 'permanent']
			);
		} catch (PDOException $exception) {
			if ((int) ($exception->errorInfo[1] ?? 0) !== 19) {
				throw $exception;
			}
			Flash::set('error', 'Suppression impossible : cet élément est encore lié à une commande ou à un autre enregistrement.');
			$this->redirect();
			return;
		}

		if (!$deleted) {
			Flash::set('error', 'Cet élément est introuvable ou déjà supprimé définitivement.');
			$this->redirect();
			return;
		}

		$message = 'L’élément a été supprimé définitivement.';
		if ($imagePath !== null && !Product::imagePathIsReferenced($imagePath) && !ProductImageUpload::delete($imagePath)) {
			error_log('Unable to remove permanently deleted product image: ' . $imagePath);
			$message .= ' Sa photo n’a pas pu être supprimée.';
		}
		Flash::set('success', $message);
		$this->redirect();
	}

	private function verifyCsrf(): bool
	{
		if (Csrf::verify($_POST['csrf_token'] ?? null)) {
			return true;
		}

		$this->app->response()->status(403);
		http_response_code(403);
		echo 'Votre session a expiré. Veuillez réessayer.';
		return false;
	}

	private function readId(string $id): ?int
	{
		$value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		return $value === false ? null : $value;
	}

	private function recordChange(
		callable $change,
		string $action,
		string $entityType,
		int $entityId,
		array $details
	): bool {
		$user = Auth::user();
		$db = Flight::db();
		$db->beginTransaction();
		try {
			if (!$change()) {
				$db->rollBack();
				return false;
			}
			AuditLog::record($action, (int) $user['id'], $entityType, $entityId, $details);
			$db->commit();
			return true;
		} catch (Throwable $exception) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $exception;
		}
	}

	private function redirect(): void
	{
		$this->app->redirect('/admin/corbeille');
	}
}
