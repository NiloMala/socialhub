<?php

namespace App\Support\Http;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Lista paginada no formato do contrato 00. */
class Pagination
{
    /** @param class-string<JsonResource> $resource */
    public static function respond(Builder $query, Request $request, string $resource): JsonResponse
    {
        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        /** @var LengthAwarePaginator $page */
        $page = $query->paginate((int) $request->query('per_page', 20));

        return new JsonResponse([
            'data' => array_map(fn ($model) => (new $resource($model))->toArray($request), $page->items()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }
}
