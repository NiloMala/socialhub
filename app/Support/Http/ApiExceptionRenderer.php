<?php

namespace App\Support\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Converte qualquer exceção de /api no envelope de erro do contrato 00. */
class ApiExceptionRenderer
{
    private const BY_STATUS = [
        400 => ['bad_request', 'Requisição inválida.'],
        401 => ['unauthenticated', 'Faça login para continuar.'],
        403 => ['forbidden', 'Você não tem permissão para esta ação.'],
        404 => ['not_found', 'Registro não encontrado.'],
        405 => ['method_not_allowed', 'Método não permitido.'],
        409 => ['conflict', 'O registro foi alterado. Recarregue e tente de novo.'],
        413 => ['file_too_large', 'O arquivo é grande demais.'],
        419 => ['csrf_token_mismatch', 'Sua sessão expirou. Tente novamente.'],
        429 => ['too_many_requests', 'Muitas tentativas. Aguarde um pouco e tente de novo.'],
        503 => ['service_unavailable', 'Serviço em manutenção. Volte em instantes.'],
    ];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($e instanceof ApiException) {
            return $this->respond($request, $e->status, $e->errorCode, $e->getMessage());
        }

        if ($e instanceof ValidationException) {
            return $this->respond($request, 422, 'validation_failed', 'Confira os campos destacados.', $e->errors());
        }

        if ($e instanceof UniqueConstraintViolationException) {
            return $this->respond($request, 409, ...self::BY_STATUS[409]);
        }

        if ($e instanceof AuthenticationException) {
            return $this->respond($request, 401, ...self::BY_STATUS[401]);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            [$code, $message] = self::BY_STATUS[$status]
                ?? ($status < 500 ? self::BY_STATUS[400] : ['server_error', 'Erro inesperado. Tente novamente.']);

            return $this->respond($request, $status, $code, $message, headers: $e->getHeaders());
        }

        $debug = config('app.debug') ? ['exception' => $e::class, 'detail' => $e->getMessage()] : null;

        return $this->respond($request, 500, 'server_error', 'Erro inesperado. Tente novamente.', debug: $debug);
    }

    private function respond(
        Request $request,
        int $status,
        string $code,
        string $message,
        ?array $fields = null,
        array $headers = [],
        ?array $debug = null,
    ): JsonResponse {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== null) {
            $error['fields'] = $fields;
        }

        $error['request_id'] = $request->attributes->get('request_id');

        if ($debug !== null) {
            $error['debug'] = $debug;
        }

        return new JsonResponse(['error' => $error], $status, $headers);
    }
}
