<?php

namespace App\Modules\Developers\Mcp;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;

class InternalApi
{
    public function __construct(private readonly Router $router) {}

    /** @return array{0: int, 1: string} [status, corpo] */
    public function call(string $method, string $path, array $data, string $workspace): array
    {
        $outer = app('request');
        $server = [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$outer->bearerToken(),
            'HTTP_X_WORKSPACE_ID' => $workspace,
            'REMOTE_ADDR' => $outer->ip(),
        ];
        $request = $method === 'GET'
            ? Request::create('/api/v1/'.$path, $method, $data, server: $server)
            : Request::create('/api/v1/'.$path, $method, server: $server, content: json_encode((object) $data));

        // Atributo interno: o cliente não consegue enviar isto de fora.
        if ($outer->attributes->get('api_key')?->oauth_client_id) {
            $request->attributes->set('mcp_key', $outer->attributes->get('api_key'));
        }

        app()->instance('request', $request);

        try {
            $response = $this->router->dispatch($request);
        } finally {
            app()->instance('request', $outer);
        }

        return [$response->getStatusCode(), (string) $response->getContent()];
    }
}
