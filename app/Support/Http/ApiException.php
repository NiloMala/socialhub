<?php

namespace App\Support\Http;

use RuntimeException;

/** Erro de negócio com código estável, documentado nos contratos. */
class ApiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 400,
    ) {
        parent::__construct($message);
    }
}
