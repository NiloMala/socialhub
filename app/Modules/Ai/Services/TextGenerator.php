<?php

namespace App\Modules\Ai\Services;

interface TextGenerator
{
    public function configured(): bool;

    /** @throws AiException */
    public function generate(string $system, string $prompt): TextResult;
}
