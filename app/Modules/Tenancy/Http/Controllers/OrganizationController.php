<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\CreateOrganization;
use App\Modules\Tenancy\Http\Resources\MembershipResource;
use App\Modules\Tenancy\Http\Resources\OrganizationResource;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController
{
    public function store(Request $request, CreateOrganization $create): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all_with_bc'],
        ]);

        $member = $create->handle($request->user(), $data['name'], $data['timezone'] ?? null);
        MembershipResource::load($member->newCollection([$member]));

        return (new MembershipResource($member))->response()->setStatusCode(201);
    }

    public function show(TenantContext $tenant): OrganizationResource
    {
        return new OrganizationResource($tenant->organization());
    }

    public function update(Request $request, TenantContext $tenant): OrganizationResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all_with_bc'],
        ]);

        $organization = $tenant->organization();
        $organization->update($data);

        if ($organization->wasChanged()) {
            Audit::record('organization.updated', $request->user()->id, $organization->id, $organization, [
                'changed' => array_keys(array_intersect_key($organization->getChanges(), $data)),
            ]);
        }

        return new OrganizationResource($organization);
    }
}
