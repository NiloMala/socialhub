<?php

namespace App\Modules\Developers\Mcp;

use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Ferramenta MCP que executa uma rota da própria API REST, com a mesma chave.
 * Validação, escopos, isolamento e auditoria são exatamente os da API.
 */
class ApiTool extends Tool
{
    /**
     * @param  string  $path  Ex.: "posts/{post_id}/publish"
     * @param  Closure(JsonSchema): array|null  $arguments
     */
    public function __construct(
        string $name,
        string $description,
        private readonly string $method,
        private readonly string $path,
        private readonly bool $inWorkspace = true,
        private readonly ?Closure $arguments = null,
        private readonly array $fixed = [],
    ) {
        $this->name = $name;
        $this->description = $description;
    }

    public function schema(JsonSchema $schema): array
    {
        $fields = [];

        if ($this->inWorkspace) {
            $fields['workspace_id'] = $schema->string()->description('ID do workspace (veja list_workspaces).')->required();
        }

        foreach ($this->pathParameters() as $name) {
            $fields[$name] = $schema->string()->required();
        }

        return $fields + ($this->arguments ? ($this->arguments)($schema) : []);
    }

    public function annotations(): array
    {
        return ['readOnlyHint' => $this->method === 'GET'];
    }

    public function handle(Request $request, InternalApi $api): Response
    {
        $input = $request->all();
        $workspace = $this->inWorkspace ? (string) ($input['workspace_id'] ?? '') : '';
        $path = $this->path;

        foreach ($this->pathParameters() as $name) {
            $value = (string) ($input[$name] ?? '');

            // Impede que um ID vire outro caminho da API.
            if (! preg_match('/^[0-9A-Za-z]{1,40}$/', $value)) {
                return Response::error("Parâmetro {$name} inválido.");
            }

            $path = str_replace('{'.$name.'}', $value, $path);
            unset($input[$name]);
        }

        unset($input['workspace_id']);

        [$status, $body] = $api->call($this->method, $path, $this->fixed + $input, $workspace);

        return $status < 400 ? Response::text($body) : Response::error($body !== '' ? $body : "Erro HTTP {$status}.");
    }

    /** @return list<string> */
    private function pathParameters(): array
    {
        preg_match_all('/\{(\w+)\}/', $this->path, $matches);

        return $matches[1];
    }
}
