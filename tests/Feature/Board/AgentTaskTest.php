<?php

namespace Tests\Feature\Board;

use App\Modules\Board\Models\AgentTask;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentTaskTest extends TestCase
{
    use RefreshDatabase;

    private $owner;

    private $organization;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->makeUser();
        $this->organization = $this->makeOrganization($this->owner);
        $this->actingAs($this->owner);
        $headers = ['X-Organization-Id' => $this->organization->id];
        $workspace = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        $this->headers = $headers + ['X-Workspace-Id' => $workspace];
    }

    public function test_a_person_asks_and_only_the_right_agent_answers(): void
    {
        $claude = $this->key('Claude');
        $muse = $this->key('Muse');

        $id = $this->person()->postJson('/api/v1/agent-tasks', ['title' => 'Revisar as legendas', 'assignee' => 'claude'], $this->headers)
            ->assertCreated()
            ->assertJsonPath('data.assignee', 'Claude')
            ->assertJsonPath('data.created_by_agent', null)
            ->json('data.id');

        $this->agent($muse)->getJson('/api/v1/agent-tasks')->assertOk()->assertJsonCount(0, 'data');
        $this->agent($muse)->getJson("/api/v1/agent-tasks/{$id}")->assertNotFound();
        $this->agent($claude)->getJson('/api/v1/attention')->assertOk()->assertJsonPath('data.open_tasks.total', 1);
        $this->agent($muse)->getJson('/api/v1/attention')->assertJsonPath('data.open_tasks.total', 0);

        $this->agent($claude)->postJson("/api/v1/agent-tasks/{$id}/complete", ['message' => 'Revisadas.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.messages.0.agent_name', 'Claude');

        // A pessoa responde e o recado volta a ficar aberto.
        $this->person()->postJson("/api/v1/agent-tasks/{$id}/messages", ['message' => 'Faltou a última.'], $this->headers)
            ->assertCreated()->assertJsonPath('data.status', 'open');
    }

    public function test_only_agents_with_access_to_the_workspace_are_listed(): void
    {
        $this->key('Claude');
        $this->key('Muse');
        $other = $this->person()->postJson('/api/v1/workspaces', ['name' => 'Cliente B'], $this->headers)
            ->assertCreated()->json('data.id');
        ApiKey::withoutGlobalScopes()->where('name', 'Muse')->firstOrFail()->setWorkspaces([$other]);
        ApiKey::withoutGlobalScopes()->where('name', 'Claude')->update(['all_workspaces' => true]); // chave antiga

        $this->person()->getJson('/api/v1/agent-tasks/agents', $this->headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Claude');
        $this->person()->postJson('/api/v1/agent-tasks', ['title' => 'x', 'assignee' => 'Muse'], $this->headers)
            ->assertStatus(422)->assertJsonPath('error.code', 'unknown_agent');

        $there = ['X-Workspace-Id' => $other] + $this->headers;
        $this->person()->getJson('/api/v1/agent-tasks/agents', $there)
            ->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_an_agent_can_pass_work_on_but_not_cancel_or_finish_for_others(): void
    {
        $claude = $this->key('Claude');
        $muse = $this->key('Muse');

        $id = $this->agent($muse)->postJson('/api/v1/agent-tasks', ['title' => 'Escrever o post', 'assignee' => 'Claude'])
            ->assertCreated()->assertJsonPath('data.created_by_agent', 'Muse')->json('data.id');

        $this->agent($muse)->postJson("/api/v1/agent-tasks/{$id}/complete")->assertForbidden()->assertJsonPath('error.code', 'task_not_yours');
        $this->agent($claude)->postJson("/api/v1/agent-tasks/{$id}/cancel")->assertForbidden()->assertJsonPath('error.code', 'person_required');
        $this->person()->postJson("/api/v1/agent-tasks/{$id}/cancel", [], $this->headers)->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->agent($claude)->postJson("/api/v1/agent-tasks/{$id}/messages", ['message' => 'oi'])->assertStatus(422);
        $this->person()->postJson('/api/v1/agent-tasks', ['title' => 'x', 'assignee' => 'Ninguém'], $this->headers)
            ->assertStatus(422)->assertJsonPath('error.code', 'unknown_agent');
    }

    public function test_scopes_and_roles_limit_who_writes(): void
    {
        $reader = $this->key('Leitor', ['posts.view']);
        $outsider = $this->key('Marcas', ['brands.view']);

        $this->agent($reader)->getJson('/api/v1/agent-tasks')->assertOk();
        $this->agent($reader)->postJson('/api/v1/agent-tasks', ['title' => 'x'])->assertForbidden();
        $this->agent($outsider)->getJson('/api/v1/agent-tasks')->assertForbidden();

        $analyst = $this->addMember($this->organization, Role::Analyst);
        $this->person($analyst)->postJson('/api/v1/agent-tasks', ['title' => 'x'], $this->headers)->assertForbidden();
    }

    public function test_another_organization_sees_nothing(): void
    {
        $id = $this->person()->postJson('/api/v1/agent-tasks', ['title' => 'Nosso recado'], $this->headers)->json('data.id');

        $other = $this->makeUser();
        $foreign = $this->makeOrganization($other, 'Outra');
        $headers = ['X-Organization-Id' => $foreign->id];
        $this->person($other);
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        $this->getJson('/api/v1/agent-tasks', $headers)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/agent-tasks/{$id}", $headers)->assertNotFound();
        $this->postJson("/api/v1/agent-tasks/{$id}/messages", ['message' => 'x'], $headers)->assertNotFound();
        $this->assertSame('Nosso recado', AgentTask::query()->withoutGlobalScopes()->sole()->title);
    }

    private function key(string $name, array $scopes = ['posts.view', 'posts.create']): string
    {
        return $this->person()->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => $name, 'scopes' => $scopes], $this->headers)
            ->assertCreated()->json('data.token');
    }

    private function person($user = null): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();

        return $this->actingAs($user ?? $this->owner);
    }

    private function agent(string $token): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();

        return $this->withToken($token)->withHeader('X-Workspace-Id', $this->headers['X-Workspace-Id']);
    }
}
