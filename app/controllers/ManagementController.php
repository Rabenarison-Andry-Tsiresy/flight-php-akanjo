<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\Helpers\ProductImageUpload;
use app\Helpers\ProductImageUploadException;
use app\models\AuditLog;
use app\models\Category;
use app\models\Order;
use app\models\Product;
use app\models\Stats;
use app\models\User;
use Flight;
use flight\Engine;
use Throwable;
use PDOException;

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
		$this->app->redirect('/gestion/produits');
	}

	public function showProducts(): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);
		$user = Auth::user();
		$isAdmin = $user['role'] === 'administrateur';
		$stockFilter = is_string($_GET['stock'] ?? null) && in_array($_GET['stock'], ['low', 'out'], true)
			? $_GET['stock']
			: '';
		if ($stockFilter === '' && (($_GET['stock_bas'] ?? '') === '1')) {
			$stockFilter = 'low';
		}
		$productId = filter_var($_GET['product'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$page = $requestedPage === false ? 1 : $requestedPage;
		$products = Product::paginateForManagement(
			$page,
			20,
			$stockFilter,
			$productId === false ? null : $productId
		);
		$stockOnly = $stockFilter === 'low';

		$this->app->render('management', [
			'user' => $user,
			'isAdmin' => $isAdmin,
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'productCreateToken' => bin2hex(random_bytes(16)),
			'lowStockThreshold' => Product::LOW_STOCK_THRESHOLD,
			'lowStockCount' => Stats::lowStockCount(Product::LOW_STOCK_THRESHOLD),
			'overdueDays' => Order::OVERDUE_AFTER_DAYS,
			'overdueOrderCount' => Stats::overdueOrderCount(Order::OVERDUE_AFTER_DAYS),
			'categories' => Category::all(),
			'products' => $products['items'],
			'productTotal' => $products['total'],
			'productPage' => $products['page'],
			'productPages' => $products['pages'],
			'stockFilter' => $stockFilter,
			'productFilter' => $productId === false ? '' : (string) $productId,
			'stockOnly' => $stockOnly,
		]);
	}

	public function accounts(): void
	{
		Auth::requireRole(['administrateur']);
		$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$accounts = User::paginate($requestedPage === false ? 1 : $requestedPage, 25, $search);
		$this->app->render('admin/accounts', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'users' => $accounts['items'],
			'roles' => User::ROLES,
			'query' => $search,
			'page' => $accounts['page'],
			'totalPages' => $accounts['pages'],
			'total' => $accounts['total'],
		]);
	}

	public function overdueOrders(): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);

		$this->app->render('overdue-orders', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'orders' => Order::overduePending(),
			'overdueDays' => Order::OVERDUE_AFTER_DAYS,
		]);
	}

	public function createProduct(): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);
		if ($this->requestExceedsPostLimit()) {
			$this->respondProduct(false, 'La photo ne peut pas dépasser 5 Mo.', 413);
			return;
		}
		if (!$this->verifyCsrf()) {
			return;
		}

		$requestToken = is_string($_POST['request_token'] ?? null) ? $_POST['request_token'] : '';
		if (!preg_match('/\A[a-f0-9]{32}\z/', $requestToken)) {
			$this->respondProduct(false, 'Le formulaire a expiré. Actualisez la page et réessayez.', 422);
			return;
		}

		$data = $this->readProductData();
		if ($data === null) {
			$this->respondProduct(false, 'Vérifiez les champs : nom, catégorie, prix et stock sont obligatoires et doivent être valides.', 422);
			return;
		}

		try {
			$requestFingerprint = $this->productCreateFingerprint($data);
		} catch (ProductImageUploadException $exception) {
			$this->respondProduct(false, $exception->getMessage(), $exception->statusCode());
			return;
		}

		$completedRequest = $this->findProductCreateRequest($requestToken);
		if ($completedRequest !== null) {
			if (!hash_equals($completedRequest['fingerprint'], $requestFingerprint)) {
				$this->respondProduct(false, 'Ce formulaire a déjà été envoyé avec d’autres données. Actualisez la page avant de réessayer.', 409);
				return;
			}
			$this->respondProduct(true, 'Cette demande avait déjà été enregistrée.', 200, [
				'product_id' => $completedRequest['product_id'],
			]);
			return;
		}

		try {
			$data['image_path'] = ProductImageUpload::store($_FILES['image'] ?? null);
		} catch (ProductImageUploadException $exception) {
			$this->respondProduct(false, $exception->getMessage(), $exception->statusCode());
			return;
		}

		try {
			$productId = Product::create($data);
		} catch (PDOException $exception) {
			$this->deleteUploadedImage($data['image_path']);
			error_log('Unable to create product: ' . $exception->getMessage());
			$this->respondProduct(false, 'Le vêtement n’a pas pu être enregistré. Réessayez.', 500);
			return;
		}

		$this->rememberProductCreateRequest($requestToken, $requestFingerprint, $productId);
		$this->respondProduct(true, 'Le vêtement a été ajouté au catalogue.', 201, ['product_id' => $productId]);
	}

	public function updateProduct(string $id): void
	{
		Auth::requireRole(self::PRODUCT_MANAGERS);
		if ($this->requestExceedsPostLimit()) {
			$this->respondProduct(false, 'La photo ne peut pas dépasser 5 Mo.', 413);
			return;
		}
		if (!$this->verifyCsrf()) {
			return;
		}

		$productId = $this->readId($id);
		$product = $productId === null ? null : Product::find($productId);
		if ($product === null) {
			$this->respondProduct(false, 'Ce vêtement n’existe plus.', 404);
			return;
		}

		$data = $this->readProductData();
		if ($data === null) {
			$this->respondProduct(false, 'Vérifiez les champs : nom, catégorie, prix et stock sont obligatoires et doivent être valides.', 422);
			return;
		}

		$oldImagePath = $product['image_path'] ?? null;
		try {
			$uploadedImagePath = ProductImageUpload::store($_FILES['image'] ?? null);
		} catch (ProductImageUploadException $exception) {
			$this->respondProduct(false, $exception->getMessage(), $exception->statusCode());
			return;
		}
		$data['image_path'] = $uploadedImagePath ?? $oldImagePath;

		try {
			$updated = Product::update($productId, $data);
		} catch (PDOException $exception) {
			$this->deleteUploadedImage($uploadedImagePath);
			error_log('Unable to update product: ' . $exception->getMessage());
			$this->respondProduct(false, 'Les modifications du vêtement n’ont pas pu être enregistrées. Réessayez.', 500);
			return;
		}
		if (!$updated) {
			$this->deleteUploadedImage($uploadedImagePath);
			$this->respondProduct(false, 'Ce vêtement n’existe plus.', 404);
			return;
		}

		$message = 'Le vêtement a été mis à jour.';
		if ($uploadedImagePath !== null && $oldImagePath !== null && $oldImagePath !== $uploadedImagePath) {
			$message = $this->deleteImageIfUnreferenced($oldImagePath, $message);
		}
		$this->respondProduct(true, $message);
	}

	public function deleteProduct(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$productId = $this->readId($id);
		$product = $productId === null ? null : Product::find($productId);
		if ($product === null || !$this->recordChange(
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

		Flash::set('success', 'Le vêtement a été retiré du catalogue. Sa photo est conservée pendant son séjour dans la corbeille.');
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
			$this->redirectTo('/admin/comptes');
			return;
		}
		if ($target['role'] === $role) {
			Flash::set('success', 'Ce compte possède déjà ce rôle.');
			$this->redirectTo('/admin/comptes');
			return;
		}
		if ($target['role'] === 'administrateur' && $role !== 'administrateur' && User::activeAdminCount() <= 1) {
			Flash::set('error', 'Impossible de retirer le rôle du dernier administrateur actif.');
			$this->redirectTo('/admin/comptes');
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
			$this->redirectTo('/admin/comptes');
			return;
		}
		Flash::set('success', 'Le rôle du compte a été mis à jour.');
		$this->redirectTo('/admin/comptes');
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
			$this->redirectTo('/admin/comptes');
			return;
		}
		if ($target['role'] === 'administrateur' && User::activeAdminCount() <= 1) {
			Flash::set('error', 'Impossible de supprimer le dernier administrateur actif.');
			$this->redirectTo('/admin/comptes');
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
			$this->redirectTo('/admin/comptes');
			return;
		}

		Flash::set('success', 'Le compte a été supprimé de la boutique. Son historique de commandes est conservé.');
		$this->redirectTo('/admin/comptes');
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

	private function productCreateFingerprint(array $data): string
	{
		$image = $_FILES['image'] ?? null;
		$imageFingerprint = '';
		if (is_array($image) && ($image['error'] ?? null) === UPLOAD_ERR_OK) {
			$temporaryPath = $image['tmp_name'] ?? null;
			if (!is_string($temporaryPath) || !is_file($temporaryPath) || !is_readable($temporaryPath)) {
				throw new ProductImageUploadException('Le fichier envoyé est invalide.', 400);
			}
			$imageFingerprint = hash_file('sha256', $temporaryPath);
			if ($imageFingerprint === false) {
				throw new ProductImageUploadException('Le fichier envoyé ne peut pas être vérifié.', 500);
			}
		}

		return hash('sha256', serialize([$data, $imageFingerprint]));
	}

	private function findProductCreateRequest(string $requestToken): ?array
	{
		$requests = $_SESSION['product_create_requests'] ?? [];
		if (!is_array($requests)) {
			$requests = [];
		}

		$expiresBefore = time() - 86400;
		foreach ($requests as $token => $request) {
			if (!is_array($request) || (int) ($request['created_at'] ?? 0) < $expiresBefore) {
				unset($requests[$token]);
			}
		}
		$_SESSION['product_create_requests'] = $requests;

		$request = $requests[$requestToken] ?? null;
		if (!is_array($request)
			|| !is_string($request['fingerprint'] ?? null)
			|| !is_int($request['product_id'] ?? null)
		) {
			return null;
		}

		return $request;
	}

	private function rememberProductCreateRequest(string $requestToken, string $fingerprint, int $productId): void
	{
		$requests = $_SESSION['product_create_requests'] ?? [];
		if (!is_array($requests)) {
			$requests = [];
		}

		$requests[$requestToken] = [
			'fingerprint' => $fingerprint,
			'product_id' => $productId,
			'created_at' => time(),
		];
		uasort($requests, static function (array $left, array $right): int {
			return (int) $left['created_at'] <=> (int) $right['created_at'];
		});
		if (count($requests) > 50) {
			$requests = array_slice($requests, -50, null, true);
		}
		$_SESSION['product_create_requests'] = $requests;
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
		if ($this->isAjax()) {
			$this->app->json(['success' => false, 'message' => 'Votre session a expiré. Veuillez réessayer.'], 403);
			return false;
		}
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

	private function respondProduct(bool $success, string $message, int $status = 200, array $data = []): void
	{
		if ($this->isAjax()) {
			$this->app->json(array_merge(['success' => $success, 'message' => $message], $data), $status);
			return;
		}

		Flash::set($success ? 'success' : 'error', $message);
		$this->redirect();
	}

	private function isAjax(): bool
	{
		return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
	}

	private function requestExceedsPostLimit(): bool
	{
		$contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT);
		if ($contentLength === false || $contentLength < 1 || $_POST !== [] || $_FILES !== []) {
			return false;
		}

		$postLimit = trim((string) ini_get('post_max_size'));
		if (!preg_match('/\A(\d+)\s*([KMG]?)\z/i', $postLimit, $parts)) {
			return false;
		}

		$multiplier = match (strtoupper($parts[2])) {
			'G' => 1024 * 1024 * 1024,
			'M' => 1024 * 1024,
			'K' => 1024,
			default => 1,
		};

		return $contentLength > (int) $parts[1] * $multiplier;
	}

	private function deleteUploadedImage(?string $imagePath): void
	{
		if ($imagePath !== null && !ProductImageUpload::delete($imagePath)) {
			error_log('Unable to remove an unreferenced uploaded product image: ' . $imagePath);
		}
	}

	private function deleteImageIfUnreferenced(string $imagePath, string $successMessage): string
	{
		if (Product::imagePathIsReferenced($imagePath)) {
			return $successMessage;
		}
		if (!ProductImageUpload::delete($imagePath)) {
			error_log('Unable to remove product image: ' . $imagePath);
			return $successMessage . ' La photo précédente n’a pas pu être supprimée.';
		}

		return $successMessage;
	}

	private function redirect(): void
	{
		$this->redirectTo('/gestion/produits');
	}

	private function redirectTo(string $path): void
	{
		$this->app->redirect($path);
	}
}
