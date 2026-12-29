<?php

namespace App\Modules\Ai\Services;

use RuntimeException;

/** Falha do provedor. errorCode é o código público do contrato. */
class AiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 502,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly ?string $model = null,
    ) {
        parent::__construct($message);
    }
}
