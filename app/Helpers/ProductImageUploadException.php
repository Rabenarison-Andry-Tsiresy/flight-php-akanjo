<?php

namespace app\Helpers;

use RuntimeException;

class ProductImageUploadException extends RuntimeException
{
	private int $statusCode;

	public function __construct(string $message, int $statusCode = 422)
	{
		parent::__construct($message);
		$this->statusCode = $statusCode;
	}

	public function statusCode(): int
	{
		return $this->statusCode;
	}
}
