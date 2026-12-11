<?php

namespace app\Helpers;

class ProductImageUpload
{
	public const MAX_BYTES = 5242880;

	private const MIME_EXTENSIONS = [
		'image/jpeg' => ['jpg', 'jpeg'],
		'image/png' => ['png'],
		'image/webp' => ['webp'],
	];

	public static function validate(array $file): ?array
	{
		$error = $file['error'] ?? null;
		if (!is_int($error)) {
			throw new ProductImageUploadException('Le fichier envoyé est invalide.', 400);
		}
		if ($error === UPLOAD_ERR_NO_FILE) {
			return null;
		}
		if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
			throw new ProductImageUploadException('La photo ne peut pas dépasser 5 Mo.', 413);
		}
		if ($error !== UPLOAD_ERR_OK) {
			throw new ProductImageUploadException('Le téléversement de la photo a échoué.', 400);
		}

		$temporaryPath = $file['tmp_name'] ?? null;
		$originalName = $file['name'] ?? null;
		if (!is_string($temporaryPath) || !is_file($temporaryPath) || !is_readable($temporaryPath) || !is_string($originalName)) {
			throw new ProductImageUploadException('Le fichier envoyé est invalide.', 400);
		}

		$size = filesize($temporaryPath);
		if ($size === false || $size < 1) {
			throw new ProductImageUploadException('La photo est vide ou illisible.', 422);
		}
		if ($size > self::MAX_BYTES) {
			throw new ProductImageUploadException('La photo ne peut pas dépasser 5 Mo.', 413);
		}

		$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
		$mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
		if (!isset(self::MIME_EXTENSIONS[$mime]) || !in_array($extension, self::MIME_EXTENSIONS[$mime], true)) {
			throw new ProductImageUploadException('Format refusé. Choisissez une image JPG, JPEG, PNG ou WEBP.', 415);
		}

		$image = @getimagesize($temporaryPath);
		if (!$image || ($image['mime'] ?? null) !== $mime) {
			throw new ProductImageUploadException('Le fichier ne contient pas une image valide.', 415);
		}
		if ($image[0] * $image[1] > 40000000) {
			throw new ProductImageUploadException('Les dimensions de la photo sont trop importantes.', 422);
		}

		return [
			'temporary_path' => $temporaryPath,
			'extension' => $mime === 'image/jpeg' ? 'jpg' : self::MIME_EXTENSIONS[$mime][0],
		];
	}

	public static function store(?array $file): ?string
	{
		if ($file === null) {
			return null;
		}

		$validated = self::validate($file);
		if ($validated === null) {
			return null;
		}
		if (!is_uploaded_file($validated['temporary_path'])) {
			throw new ProductImageUploadException('Le fichier envoyé ne provient pas d’un téléversement valide.', 400);
		}

		$directory = dirname(__DIR__, 2) . '/public/uploads/products';
		if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
			throw new ProductImageUploadException('Le dossier de stockage des photos est indisponible.', 500);
		}

		$filename = bin2hex(random_bytes(16)) . '.' . $validated['extension'];
		$destination = $directory . DIRECTORY_SEPARATOR . $filename;
		if (!move_uploaded_file($validated['temporary_path'], $destination)) {
			throw new ProductImageUploadException('La photo n’a pas pu être enregistrée.', 500);
		}

		return '/uploads/products/' . $filename;
	}

	public static function isPublicPath(?string $path): bool
	{
		return is_string($path)
			&& preg_match('/\A\/uploads\/products\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $path) === 1;
	}

	public static function delete(string $path): bool
	{
		if (!self::isPublicPath($path)) {
			return false;
		}

		$directory = dirname(__DIR__, 2) . '/public/uploads/products';
		$filename = basename($path);
		$target = $directory . DIRECTORY_SEPARATOR . $filename;
		if (is_link($target)) {
			return false;
		}
		if (!file_exists($target)) {
			return true;
		}

		return is_file($target) && unlink($target);
	}
}
