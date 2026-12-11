<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\Category;
use flight\Engine;
use PDOException;

class CategoryManagementController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireRole(['administrateur']);
		$this->app->render('admin/categories', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'categories' => Category::allWithCount(),
		]);
	}

	public function create(): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$name = $this->readName();
		if ($name === null) {
			Flash::set('error', 'Le nom de la catégorie doit contenir entre 1 et 80 caractères.');
			$this->redirect();
			return;
		}
		if (Category::nameExists($name)) {
			Flash::set('error', 'Une catégorie porte déjà ce nom.');
			$this->redirect();
			return;
		}

		try {
			Category::create($name);
		} catch (PDOException $exception) {
			error_log('Unable to create category: ' . $exception->getMessage());
			Flash::set('error', 'La catégorie n’a pas pu être créée. Réessayez.');
			$this->redirect();
			return;
		}

		Flash::set('success', 'La catégorie a été créée.');
		$this->redirect();
	}

	public function update(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$categoryId = $this->readId($id);
		$name = $this->readName();
		if ($categoryId === null || Category::find($categoryId) === null || $name === null) {
			Flash::set('error', 'La catégorie ou son nom est invalide.');
			$this->redirect();
			return;
		}
		if (Category::nameExists($name, $categoryId)) {
			Flash::set('error', 'Une autre catégorie porte déjà ce nom.');
			$this->redirect();
			return;
		}

		try {
			Category::update($categoryId, $name);
		} catch (PDOException $exception) {
			error_log('Unable to update category: ' . $exception->getMessage());
			Flash::set('error', 'La catégorie n’a pas pu être modifiée. Réessayez.');
			$this->redirect();
			return;
		}

		Flash::set('success', 'La catégorie a été mise à jour.');
		$this->redirect();
	}

	public function delete(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!$this->verifyCsrf()) {
			return;
		}

		$categoryId = $this->readId($id);
		if ($categoryId === null || Category::find($categoryId) === null) {
			Flash::set('error', 'Cette catégorie est introuvable.');
		} elseif (!Category::delete($categoryId)) {
			Flash::set('error', 'Cette catégorie ne peut pas être supprimée car des produits y sont associés.');
		} else {
			Flash::set('success', 'La catégorie a été supprimée et l’action a été journalisée.');
		}
		$this->redirect();
	}

	private function verifyCsrf(): bool
	{
		if (Csrf::verify($_POST['csrf_token'] ?? null)) {
			return true;
		}

		$this->app->response()->status(403);
		http_response_code(403);
		echo 'Votre session a expiré. Veuillez actualiser la page.';
		return false;
	}

	private function readName(): ?string
	{
		$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
		return $name !== '' && mb_strlen($name) <= 80 ? $name : null;
	}

	private function readId(string $id): ?int
	{
		$value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		return $value === false ? null : $value;
	}

	private function redirect(): void
	{
		$this->app->redirect('/gestion/categories');
	}
}
