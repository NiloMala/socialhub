<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Services\Report;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController
{
    public function __construct(private readonly TenantContext $tenant, private readonly Report $report) {}

    public function show(Request $request): JsonResponse
    {
        return new JsonResponse(['data' => $this->build($request)]);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->build($request, all: true);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // acentos no Excel
            $columns = ['published_at', 'provider', 'username', 'text', 'url', 'likes', 'replies', 'reposts', 'quotes', 'bookmarks', 'engagement'];
            fputcsv($out, $columns, escape: '');

            foreach ($report['all_posts'] as $post) {
                // Texto iniciado por =, +, - ou @ viraria fórmula na planilha.
                fputcsv($out, array_map(function ($column) use ($post) {
                    $value = $post[$column];

                    return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
                }, $columns), escape: '');
            }

            fclose($out);
        }, 'relatorio.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function build(Request $request, bool $all = false): array
    {
        $f = $request->validate([
            'from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date'],
            'brand_id' => ['sometimes', 'string'], 'provider' => ['sometimes', 'string'],
        ]);
        $to = isset($f['to']) ? Carbon::parse($f['to'])->utc() : now();
        $from = isset($f['from']) ? Carbon::parse($f['from'])->utc() : $to->copy()->subDays(30);

        if ($from->greaterThan($to) || $from->diffInDays($to) > 366) {
            throw ValidationException::withMessages(['from' => ['Período inválido (máximo de um ano).']]);
        }

        $workspace = $this->tenant->workspace()->id;
        $report = $this->report->build($workspace, $from, $to, $this->tenant->organization()->timezone, $f['brand_id'] ?? null, $f['provider'] ?? null);

        if ($all) {
            $report['all_posts'] = $this->report->posts($report['accounts']->pluck('account_id'), $from, $to, $f['brand_id'] ?? null);
        }

        return $report;
    }
}
