<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\Category;
use app\models\Product;
use flight\Engine;

class StoreController
{
	private const CATALOG_PAGE_SIZE = 12;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function home(): void
	{
		$this->app->render('home', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'categories' => Category::allWithAvailableCount(),
			'products' => Product::available(),
		]);
	}

	public function catalog(): void
	{
		[$filters, $error] = $this->parseFilters($_GET);
		$results = $error === null
			? Product::search($filters, $filters['page'], self::CATALOG_PAGE_SIZE, $filters['sort'])
			: ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => self::CATALOG_PAGE_SIZE];
		$options = Product::filterOptions();

		$this->app->render('catalog', [
			'user' => Auth::user(),
			'csrfToken' => $_SESSION['csrf_token'] ?? '',
			'cspNonce' => $this->app->get('csp_nonce'),
			'scriptNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'categories' => Category::allWithAvailableCount(),
			'sizes' => $options['sizes'],
			'colors' => $options['colors'],
			'filters' => $filters,
			'items' => $results['items'],
			'total' => $results['total'],
			'page' => $results['page'],
			'pages' => $results['pages'],
			'error' => $error,
		]);
	}

	public function catalogData(): void
	{
		[$filters, $error] = $this->parseFilters($_GET);
		if ($error !== null) {
			$this->app->json(['error' => $error], 400);
			return;
		}

		$this->app->json(Product::search($filters, $filters['page'], self::CATALOG_PAGE_SIZE, $filters['sort']));
	}

	private function parseFilters(array $input): array
	{
		$error = null;
		$filters = [
			'q' => $this->readString($input, 'q', 100, $error),
			'size' => $this->readString($input, 'size', 20, $error),
			'color' => $this->readString($input, 'color', 40, $error),
			'category_id' => null,
			'min_price' => $this->readPrice($input, 'min_price', $error),
			'max_price' => $this->readPrice($input, 'max_price', $error),
			'page' => $this->readPage($input, $error),
			'sort' => $this->readString($input, 'sort', 20, $error),
		];
		if ($filters['sort'] === '') {
			$filters['sort'] = 'name';
		} elseif (!in_array($filters['sort'], Product::sortOptions(), true)) {
			$error = 'Le tri sélectionné est invalide.';
		}

		if (isset($input['category']) && $input['category'] !== '') {
			$categoryId = is_scalar($input['category'])
				? filter_var($input['category'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
				: false;
			if ($categoryId === false) {
				$error = 'La catégorie sélectionnée est invalide.';
			} else {
				$filters['category_id'] = $categoryId;
			}
		}
		if ($filters['min_price'] !== null && $filters['max_price'] !== null && $filters['min_price'] > $filters['max_price']) {
			$error = 'Le prix minimum ne peut pas dépasser le prix maximum.';
		}

		return [$filters, $error];
	}

	private function readPage(array $input, ?string &$error): int
	{
		if (!isset($input['page']) || $input['page'] === '') {
			return 1;
		}
		$page = is_scalar($input['page'])
			? filter_var($input['page'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		if ($page === false) {
			$error = 'La page demandée est invalide.';
			return 1;
		}

		return $page;
	}

	private function readString(array $input, string $key, int $maxLength, ?string &$error): string
	{
		if (!isset($input[$key])) {
			return '';
		}
		if (!is_scalar($input[$key])) {
			$error = 'Un des filtres est invalide.';
			return '';
		}

		$value = trim((string) $input[$key]);
		if (strlen($value) > $maxLength) {
			$error = 'La valeur d’un filtre est trop longue.';
			return '';
		}

		return $value;
	}

	private function readPrice(array $input, string $key, ?string &$error): ?int
	{
		if (!isset($input[$key]) || $input[$key] === '') {
			return null;
		}
		if (!is_scalar($input[$key])) {
			$error = 'Le prix saisi est invalide.';
			return null;
		}

		$value = filter_var($input[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
		if ($value === false) {
			$error = 'Les prix doivent être des nombres entiers positifs.';
			return null;
		}

		return $value;
	}
}
