<?php

namespace App\Support\Http;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Entrega o build do front para as rotas do navegador. */
class SpaController
{
    public function __invoke(): BinaryFileResponse|Response
    {
        $index = public_path('spa/index.html');

        if (! is_file($index)) {
            return response('Front ainda não compilado. Rode "npm run build" em frontend/.', 503)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response()->file($index, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
