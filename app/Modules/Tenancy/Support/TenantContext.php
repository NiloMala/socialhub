<?php

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use Closure;
use LogicException;

/** Organização ativa na requisição ou no job. */
class TenantContext
{
    private ?Organization $organization = null;

    private ?OrganizationMember $membership = null;

    private ?Workspace $workspace = null;

    private int $bypassDepth = 0;

    public function set(Organization $organization, ?OrganizationMember $membership = null): void
    {
        $this->organization = $organization;
        $this->membership = $membership;
        $this->workspace = null;
    }

    public function setWorkspace(Workspace $workspace): void
    {
        if ($workspace->organization_id !== $this->organization()->getKey()) {
            throw new LogicException('Workspace de outra organização.');
        }

        $this->workspace = $workspace;
    }

    public function workspace(): Workspace
    {
        return $this->workspace
            ?? throw new LogicException('Nenhum workspace ativo no contexto.');
    }

    public function clear(): void
    {
        $this->organization = null;
        $this->membership = null;
        $this->workspace = null;
    }

    /** Executa em outra organização e restaura o contexto anterior (jobs síncronos, comandos). */
    public function runFor(Organization $organization, Closure $callback): mixed
    {
        $previous = [$this->organization, $this->membership, $this->workspace, $this->bypassDepth];
        $this->set($organization);
        $this->bypassDepth = 0; // nunca herdar um "sem filtro" de quem chamou

        try {
            return $callback();
        } finally {
            [$this->organization, $this->membership, $this->workspace, $this->bypassDepth] = $previous;
        }
    }

    public function organization(): Organization
    {
        return $this->organization
            ?? throw new LogicException('Nenhuma organização ativa no contexto.');
    }

    public function membership(): ?OrganizationMember
    {
        return $this->membership;
    }

    public function has(): bool
    {
        return $this->organization !== null;
    }

    public function isBypassed(): bool
    {
        return $this->bypassDepth > 0;
    }

    /** Uso restrito: leituras entre organizações já filtradas de outra forma. */
    public function withoutTenant(Closure $callback): mixed
    {
        $this->bypassDepth++;

        try {
            return $callback();
        } finally {
            $this->bypassDepth--;
        }
    }
}
