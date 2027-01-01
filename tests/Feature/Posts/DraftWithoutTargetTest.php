<?php

namespace Tests\Feature\Posts;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftWithoutTargetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_draft_needs_no_destination_but_cannot_move_forward_without_one(): void
    {
        $owner = $this->makeUser();
        $headers = ['X-Organization-Id' => $this->makeOrganization($owner)->id];
        $this->actingAs($owner);
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        $id = $this->postJson('/api/v1/posts', ['text' => 'Ideia para depois'], $headers)
            ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.targets', [])->json('data.id');

        foreach (['submit' => [], 'publish' => [], 'schedule' => ['scheduled_at' => now()->addDay()->toIso8601String()], 'approval-link' => []] as $action => $body) {
            $this->postJson("/api/v1/posts/{$id}/{$action}", $body, $headers)
                ->assertUnprocessable()->assertJsonPath('error.code', 'post_invalid');
        }

        $this->getJson("/api/v1/posts/{$id}", $headers)->assertJsonPath('data.status', 'draft');
    }
}
