<?php

namespace App\Modules\Developers\Services;

use App\Modules\Developers\Models\ApiKey;
use App\Support\Http\ApiException;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Header Idempotency-Key: repetir o mesmo POST devolve a primeira resposta. */
class Idempotency
{
    public function handle(Request $request, ApiKey $key, Closure $next)
    {
        $value = (string) $request->header('Idempotency-Key');

        if ($value === '' || ! $request->isMethod('post')) {
            return $next($request);
        }

        if (strlen($value) > 100) {
            throw new ApiException('idempotency_key_invalid', 'Idempotency-Key aceita até 100 caracteres.', 422);
        }

        $files = [];
        foreach ($request->allFiles() as $name => $file) {
            $files[$name] = is_array($file) ? count($file) : hash_file('sha256', $file->getRealPath());
        }
        $hash = hash('sha256', json_encode([
            $request->path(), $request->header('X-Workspace-Id'), $request->post(), $request->json()->all(), $files,
        ]));
        $where = ['api_key_id' => $key->id, 'key' => $value];
        DB::table('idempotency_keys')->where($where)->where('created_at', '<', now()->subDay())->delete();

        try {
            DB::table('idempotency_keys')->insert($where + ['request_hash' => $hash, 'created_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            $saved = DB::table('idempotency_keys')->where($where)->first();

            if (! $saved || $saved->status === null) {
                throw new ApiException('idempotency_in_progress', 'Essa requisição ainda está sendo processada.', 409);
            }
            if ($saved->request_hash !== $hash) {
                throw new ApiException('idempotency_mismatch', 'A Idempotency-Key já foi usada com outro conteúdo.', 422);
            }

            return response($saved->body, $saved->status, ['Content-Type' => 'application/json', 'Idempotent-Replayed' => 'true']);
        }

        $response = $next($request);

        // Erro do servidor ou limite de uso: o cliente pode tentar de novo.
        if ($response->getStatusCode() >= 500 || $response->getStatusCode() === 429) {
            DB::table('idempotency_keys')->where($where)->delete();
        } else {
            DB::table('idempotency_keys')->where($where)->update([
                'status' => $response->getStatusCode(), 'body' => $response->getContent(),
            ]);
        }

        return $response;
    }
}
