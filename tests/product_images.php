<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use app\Helpers\DatabaseMigrations;
use app\Helpers\ProductImageUpload;
use app\Helpers\ProductImageUploadException;
use app\models\Product;

function expectImage(bool $condition, string $message): void
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

function expectUploadError(callable $operation, int $status): void
{
	try {
		$operation();
	} catch (ProductImageUploadException $exception) {
		expectImage($exception->statusCode() === $status, 'Unexpected upload validation status: ' . $exception->statusCode());
		return;
	}

	throw new RuntimeException('Expected the image upload to be rejected.');
}

$app = Flight::app();
$app->path(dirname(__DIR__));
$app->register('db', PDO::class, ['sqlite::memory:'], static function (PDO $pdo): void {
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
	$pdo->exec('PRAGMA foreign_keys = ON');
});

$db = Flight::db();
$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
$db->exec($schema);
DatabaseMigrations::apply($db);
$migrationDb = new PDO('sqlite::memory:');
$migrationDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$migrationDb->exec(str_replace(",\n    image_path  TEXT", '', $schema));
$migrationDb->exec('PRAGMA user_version = 4');
DatabaseMigrations::apply($migrationDb);
$productColumns = $migrationDb->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
expectImage(in_array('image_path', $productColumns, true), 'The migration must add image_path to an existing database.');
$db->exec("INSERT INTO categories (name) VALUES ('Test images')");

$imagePath = '/uploads/products/' . str_repeat('a', 32) . '.jpg';
$productId = Product::create([
	'category_id' => 1,
	'name' => 'Product without image',
	'description' => '',
	'size' => '',
	'color' => '',
	'price' => 100,
	'stock' => 1,
]);
expectImage(Product::find($productId)['image_path'] === null, 'Creating a product without a photo should work.');

$productData = [
	'category_id' => 1,
	'name' => 'Product with image',
	'description' => '',
	'size' => '',
	'color' => '',
	'price' => 100,
	'stock' => 1,
	'image_path' => $imagePath,
];
$firstId = Product::create($productData);
$secondId = Product::create($productData);
expectImage(Product::imagePathIsReferenced($imagePath), 'A saved photo path should be referenceable.');
expectImage(Product::update($firstId, array_merge($productData, ['name' => 'Updated product'])), 'Updating product fields should succeed.');
expectImage(Product::find($firstId)['image_path'] === $imagePath, 'An update without a new photo must preserve the current path.');
expectImage(Product::softDelete($firstId), 'Product deletion should succeed.');
expectImage(Product::find($firstId) === null, 'Soft-deleted products should no longer be active.');
expectImage(Product::imagePathIsReferenced($imagePath), 'A shared image must remain referenced after deleting one product.');
expectImage(Product::softDelete($secondId), 'The second product deletion should succeed.');
expectImage(Product::imagePathIsReferenced($imagePath), 'Photos should remain referenced while products are in the trash for restoration.');
expectImage(ProductImageUpload::isPublicPath($imagePath), 'Generated product image paths should be accepted.');
expectImage(!ProductImageUpload::isPublicPath('/uploads/products/../../index.php'), 'Arbitrary paths must not be accepted for display or deletion.');
expectImage(ProductImageUpload::validate(['error' => UPLOAD_ERR_NO_FILE]) === null, 'A product may be submitted without a photo.');

$temporaryImage = tempnam(sys_get_temp_dir(), 'akanjo-image-test-');
if ($temporaryImage === false) {
	throw new RuntimeException('Unable to create a temporary image fixture.');
}
try {
	$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true);
	if ($png === false || file_put_contents($temporaryImage, $png) === false) {
		throw new RuntimeException('Unable to prepare a valid PNG fixture.');
	}
	$validated = ProductImageUpload::validate([
		'error' => UPLOAD_ERR_OK,
		'tmp_name' => $temporaryImage,
		'name' => 'pixel.png',
	]);
	expectImage($validated['extension'] === 'png', 'A valid PNG upload should be accepted.');

	expectUploadError(static function () use ($temporaryImage): void {
		ProductImageUpload::validate([
			'error' => UPLOAD_ERR_OK,
			'tmp_name' => $temporaryImage,
			'name' => 'pixel.php',
		]);
	}, 415);

	$handle = fopen($temporaryImage, 'wb');
	if ($handle === false || !ftruncate($handle, ProductImageUpload::MAX_BYTES + 1)) {
		throw new RuntimeException('Unable to prepare an oversized image fixture.');
	}
	fclose($handle);
	clearstatcache(true, $temporaryImage);
	expectUploadError(static function () use ($temporaryImage): void {
		ProductImageUpload::validate([
			'error' => UPLOAD_ERR_OK,
			'tmp_name' => $temporaryImage,
			'name' => 'large.png',
		]);
	}, 413);
} finally {
	unlink($temporaryImage);
}

echo "Product image tests passed.\n";
