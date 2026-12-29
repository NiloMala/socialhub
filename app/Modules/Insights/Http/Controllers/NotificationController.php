<?php

namespace App\Modules\Insights\Http\Controllers;

use App\Modules\Insights\Models\AppNotification;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController
{
    public function index(Request $request): JsonResponse
    {
        $query = $this->mine($request)->orderByDesc('created_at')->orderByDesc('id');

        return Pagination::respond($query, $request, NotificationResource::class);
    }

    public function count(Request $request): JsonResponse
    {
        return new JsonResponse(['data' => ['unread' => $this->mine($request)->whereNull('read_at')->count()]]);
    }

    public function read(Request $request, string $notification): Response
    {
        $this->mine($request)->findOrFail($notification)->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function readAll(Request $request): Response
    {
        $this->mine($request)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    private function mine(Request $request)
    {
        return AppNotification::query()->where('user_id', $request->user()->id);
    }
}
