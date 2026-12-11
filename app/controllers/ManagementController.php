<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\AuditLog;
use app\models\Category;
use app\models\Product;
use app\models\User;
use Flight;
use flight\Engine;
use Throwable;

class ManagementController
{
	private const PRODUCT_MANAGERS = ['vendeur', 'administrateur'];

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);
		$user = Auth::user();
		$isAdmin = $user['role'] === 'administrateur';

		$this->app->render('management', [
			'user' => $user,
			'isAdmin' => $isAdmin,
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'categories' => Category::all(),
			'products' => Product::allForManagement(),
			'users' => $isAdmin ? User::all() : [],
		]);
	}

	public function createProduct(): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);
		if (!$this->verifyCsrf()) {
			return;
		}

		$data = $this->readProductData();
		if ($data === null) {
			$this->redirect();
			return;
		}

		Product::create($data);
		Flash::set('success', 'Le vêtement a été ajouté au catalogue.');
		$this->redirect();
	}

	public function updateProduct(string $id): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);
		if (!$this->verifyCsrf()) {
			return;
		}

		$productId = $this->readId($id);
		if ($productId === null || Product::find($productId) === null) {
			Flash::set('error', 'Ce vêtement n’existe plus.');
			$this->redirect();
			return;
		}

		$data = $this->readProductData();
		if ($data === null) {
			$this->redirect();
			return;
		}

		Product::update($productId, $data);
		Flash::set('success', 'Le vêtement a été mis à jour.');
		$this->redirect();
	}

	public function deleteProduct(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$productId = $this->readId($id);
		if ($productId === null || !$this->recordChange(
			static function () use ($productId): bool {
				return Product::softDelete($productId);
			},
			'product_deleted',
			'product',
			$productId,
			['deletion' => 'logical']
		)) {
			Flash::set('error', 'Ce vêtement est introuvable ou déjà supprimé.');
			$this->redirect();
			return;
		}

		Flash::set('success', 'Le vêtement a été retiré du catalogue.');
		$this->redirect();
	}

	public function updateUserRole(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$userId = $this->readId($id);
		$currentUser = Auth::user();
		$role = is_scalar($_POST['role'] ?? null) ? (string) $_POST['role'] : '';
		$target = $userId === null ? null : User::find($userId);
		if ($target === null || $userId === $currentUser['id'] || !in_array($role, User::ROLES, true)) {
			Flash::set('error', 'La modification du compte est invalide. Votre propre rôle ne peut pas être modifié ici.');
			$this->redirect();
			return;
		}
		if ($target['role'] === $role) {
			Flash::set('success', 'Ce compte possède déjà ce rôle.');
			$this->redirect();
			return;
		}
		if ($target['role'] === 'administrateur' && $role !== 'administrateur' && User::activeAdminCount() <= 1) {
			Flash::set('error', 'Impossible de retirer le rôle du dernier administrateur actif.');
			$this->redirect();
			return;
		}

		if (!$this->recordChange(
			static function () use ($userId, $role): bool {
				return User::updateRole($userId, $role);
			},
			'user_role_changed',
			'user',
			$userId,
			['old_role' => $target['role'], 'new_role' => $role]
		)) {
			Flash::set('error', 'Impossible de retirer le rôle du dernier administrateur actif.');
			$this->redirect();
			return;
		}
		Flash::set('success', 'Le rôle du compte a été mis à jour.');
		$this->redirect();
	}

	public function deleteUser(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$userId = $this->readId($id);
		$currentUser = Auth::user();
		$target = $userId === null ? null : User::find($userId);
		if ($target === null || $userId === $currentUser['id']) {
			Flash::set('error', 'Ce compte est introuvable ou ne peut pas être supprimé.');
			$this->redirect();
			return;
		}
		if ($target['role'] === 'administrateur' && User::activeAdminCount() <= 1) {
			Flash::set('error', 'Impossible de supprimer le dernier administrateur actif.');
			$this->redirect();
			return;
		}
		if (!$this->recordChange(
			static function () use ($userId): bool {
				return User::softDelete($userId);
			},
			'user_deleted',
			'user',
			$userId,
			['deletion' => 'logical']
		)) {
			Flash::set('error', 'Le compte n’a pas pu être supprimé.');
			$this->redirect();
			return;
		}

		Flash::set('success', 'Le compte a été supprimé de la boutique. Son historique de commandes est conservé.');
		$this->redirect();
	}

	private function readProductData(): ?array
	{
		$categoryId = is_scalar($_POST['category_id'] ?? null)
			? filter_var($_POST['category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		$name = is_scalar($_POST['name'] ?? null) ? trim((string) $_POST['name']) : '';
		$description = is_scalar($_POST['description'] ?? null) ? trim((string) $_POST['description']) : '';
		$size = is_scalar($_POST['size'] ?? null) ? trim((string) $_POST['size']) : '';
		$color = is_scalar($_POST['color'] ?? null) ? trim((string) $_POST['color']) : '';
		$price = is_scalar($_POST['price'] ?? null)
			? filter_var($_POST['price'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
			: false;
		$stock = is_scalar($_POST['stock'] ?? null)
			? filter_var($_POST['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
			: false;

		if (
			$categoryId === false || Category::find($categoryId) === null
			|| $name === '' || strlen($name) > 120
			|| strlen($description) > 2000 || strlen($size) > 30 || strlen($color) > 50
			|| $price === false || $stock === false
		) {
			Flash::set('error', 'Vérifiez les champs : nom, catégorie, prix et stock sont obligatoires et doivent être valides.');
			return null;
		}

		return [
			'category_id' => $categoryId,
			'name' => $name,
			'description' => $description,
			'size' => $size,
			'color' => $color,
			'price' => $price,
			'stock' => $stock,
		];
	}

	private function readId(string $id): ?int
	{
		$value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		return $value === false ? null : $value;
	}

	private function verifyCsrf(): bool
	{
		if (Csrf::verify($_POST['csrf_token'] ?? null)) {
			return true;
		}

		$this->app->response()->status(403);
		http_response_code(403);
		header('Content-Type: text/plain; charset=UTF-8');
		echo 'Votre session a expiré. Veuillez réessayer.';
		return false;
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
		$this->app->redirect('/gestion');
	}
}
