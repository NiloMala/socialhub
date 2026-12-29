<?php

namespace App\Modules\Campaigns\Http\Controllers;

use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Campaigns\Models\Creator;
use App\Modules\Campaigns\Models\Deliverable;
use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Campaigns\Services\Present;
use App\Modules\Campaigns\Services\Results;
use App\Modules\Developers\Services\Webhooks;
use App\Modules\Posts\Models\Post;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CampaignController
{
    public const TYPES = ['physical_product', 'digital_product', 'service', 'launch', 'affiliate', 'ecommerce', 'event', 'leads', 'branding'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly Results $results,
        private readonly Webhooks $webhooks,
    ) {}

    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => Campaign::query()->where('workspace_id', $this->workspace())
            ->orderByDesc('id')->limit(500)->get()->map(fn ($c) => Present::model($c))]);
    }

    public function show(string $campaign): JsonResponse
    {
        $model = $this->find($campaign);
        $creators = DB::table('campaign_creators')->where('campaign_id', $model->id)->get();
        $names = Creator::whereIn('id', $creators->pluck('creator_id'))->pluck('name', 'id');

        return new JsonResponse(['data' => Present::model($model) + [
            'results' => $this->results->campaign($model),
            'creators' => $creators->map(fn ($row) => [
                'creator_id' => $row->creator_id, 'name' => $names[$row->creator_id] ?? null,
                'briefing' => $row->briefing, 'fee_cents' => (int) $row->fee_cents,
                'results' => $this->results->creator($row->creator_id, $model->id),
            ]),
            'deliverables' => Deliverable::where('campaign_id', $model->id)->orderBy('due_on')->get()->map(fn ($d) => Present::model($d)),
            'links' => TrackingLink::where('campaign_id', $model->id)->orderBy('id')->get()->map($this->presentLink(...)),
            'post_ids' => Post::where('campaign_id', $model->id)->pluck('id'),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $model = Campaign::create($this->validated($request, creating: true) + [
            'workspace_id' => $this->workspace(), 'brand_id' => null, 'type' => 'branding', 'objective' => null,
            'product' => null, 'target_audience' => null, 'budget_cents' => null, 'revenue_goal_cents' => null,
            'starts_on' => null, 'ends_on' => null, 'status' => 'draft',
        ]);
        Audit::record('campaign.created', $request->user()->id, $model->organization_id, $model);
        $this->webhooks->emit($model->organization_id, 'campaign.created', ['campaign_id' => $model->id]);

        return new JsonResponse(['data' => Present::model($model)], 201);
    }

    public function update(Request $request, string $campaign): JsonResponse
    {
        $model = $this->find($campaign);
        $model->update($this->validated($request, creating: false));
        Audit::record('campaign.updated', $request->user()->id, $model->organization_id, $model);

        return new JsonResponse(['data' => Present::model($model)]);
    }

    public function destroy(Request $request, string $campaign): Response
    {
        $model = $this->find($campaign);

        if (DB::table('conversions')->where('campaign_id', $model->id)->exists()) {
            throw new ApiException('campaign_has_conversions', 'Há vendas registradas. Encerre a campanha em vez de excluir.', 409);
        }

        $model->delete();
        Audit::record('campaign.deleted', $request->user()->id, $model->organization_id, $model);

        return response()->noContent();
    }

    public function assign(Request $request, string $campaign, string $creator): JsonResponse
    {
        $model = $this->find($campaign);
        $person = Creator::where('workspace_id', $this->workspace())->findOrFail($creator);
        $data = $request->validate([
            'briefing' => ['nullable', 'string', 'max:5000'],
            'fee_cents' => ['nullable', 'integer', 'min:0'],
        ]);
        $where = ['campaign_id' => $model->id, 'creator_id' => $person->id];
        $values = ['briefing' => $data['briefing'] ?? null, 'fee_cents' => $data['fee_cents'] ?? 0];

        if (DB::table('campaign_creators')->where($where)->exists()) {
            DB::table('campaign_creators')->where($where)->update($values);
        } else {
            DB::table('campaign_creators')->insert($where + $values + ['created_at' => now()]);
            $this->webhooks->emit($model->organization_id, 'creator.assigned', $where);
        }
        Audit::record('campaign.creator_assigned', $request->user()->id, $model->organization_id, $model);

        return $this->show($model->id);
    }

    public function unassign(string $campaign, string $creator): Response
    {
        DB::table('campaign_creators')->where('campaign_id', $this->find($campaign)->id)->where('creator_id', $creator)->delete();

        return response()->noContent();
    }

    public function attachPost(string $campaign, string $post): Response
    {
        $model = $this->find($campaign);
        Post::where('workspace_id', $this->workspace())->findOrFail($post)->forceFill(['campaign_id' => $model->id])->save();

        return response()->noContent();
    }

    public function detachPost(string $campaign, string $post): Response
    {
        Post::where('campaign_id', $this->find($campaign)->id)->findOrFail($post)->forceFill(['campaign_id' => null])->save();

        return response()->noContent();
    }

    public function storeDeliverable(Request $request, string $campaign): JsonResponse
    {
        $model = $this->find($campaign);
        $data = $request->validate([
            'creator_id' => ['required', 'string', Rule::exists('campaign_creators', 'creator_id')->where('campaign_id', $model->id)],
            'title' => ['required', 'string', 'max:190'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $deliverable = Deliverable::create($data + [
            'workspace_id' => $this->workspace(), 'campaign_id' => $model->id,
            'status' => 'requested', 'url' => null, 'due_on' => null,
        ]);

        return new JsonResponse(['data' => Present::model($deliverable)], 201);
    }

    public function updateDeliverable(Request $request, string $deliverable): JsonResponse
    {
        $model = Deliverable::where('workspace_id', $this->workspace())->findOrFail($deliverable);
        $model->update($request->validate([
            'title' => ['sometimes', 'string', 'max:190'],
            'due_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::in(['requested', 'submitted', 'approved', 'rejected', 'published'])],
            'url' => ['sometimes', 'nullable', 'url:http,https', 'max:1000'],
        ]));

        return new JsonResponse(['data' => Present::model($model)]);
    }

    public function storeLink(Request $request, string $campaign): JsonResponse
    {
        $model = $this->find($campaign);
        $data = $request->validate([
            'target_url' => ['required', 'url:http,https', 'max:1000'],
            'creator_id' => ['nullable', 'string', Rule::exists('campaign_creators', 'creator_id')->where('campaign_id', $model->id)],
            'coupon' => ['nullable', 'string', 'max:40', 'alpha_dash'],
        ]);
        $link = TrackingLink::create($data + [
            'workspace_id' => $this->workspace(), 'campaign_id' => $model->id,
            'code' => Str::random(8), 'clicks' => 0, 'creator_id' => null, 'coupon' => null,
        ]);

        return new JsonResponse(['data' => $this->presentLink($link)], 201);
    }

    private function presentLink(TrackingLink $link): array
    {
        return Present::model($link) + ['short_url' => url('/r/'.$link->code)];
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:150'],
            'brand_id' => ['sometimes', 'nullable', 'string', Rule::exists('brands', 'id')->where('workspace_id', $this->workspace())],
            'type' => ['sometimes', Rule::in(self::TYPES)],
            'objective' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'product' => ['sometimes', 'nullable', 'string', 'max:190'],
            'target_audience' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'budget_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'revenue_goal_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'starts_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'ends_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'completed', 'canceled'])],
        ]);
    }

    private function workspace(): string
    {
        return $this->tenant->workspace()->id;
    }

    private function find(string $id): Campaign
    {
        return Campaign::where('workspace_id', $this->workspace())->findOrFail($id);
    }
}
