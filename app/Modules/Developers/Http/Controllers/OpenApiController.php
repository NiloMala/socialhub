<?php

namespace App\Modules\Developers\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OpenApiController
{
    public function __invoke(): BinaryFileResponse
    {
        return response()->file(base_path('docs/openapi.json'), ['Content-Type' => 'application/json']);
    }
}
