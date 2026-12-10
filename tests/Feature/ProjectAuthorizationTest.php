<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_project(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'api')
            ->postJson(route('api.projects.store'), ['name' => 'Nuevo CRM', 'description' => 'CRM interno'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Nuevo CRM')
            ->assertJsonPath('data.owner_id', $admin->id);
    }

    public function test_member_cannot_create_update_or_delete_projects(): void
    {
        $member = User::factory()->create();
        $project = Project::factory()->create();

        $this->actingAs($member, 'api')
            ->postJson(route('api.projects.store'), ['name' => 'Intento'])
            ->assertForbidden();

        $this->actingAs($member, 'api')
            ->putJson(route('api.projects.update', $project), ['name' => 'Cambio'])
            ->assertForbidden();

        $this->actingAs($member, 'api')
            ->deleteJson(route('api.projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => $project->name]);
    }

    public function test_project_listing_is_paginated_and_filterable(): void
    {
        $admin = User::factory()->admin()->create();
        Project::factory()->count(3)->for($admin, 'owner')->create();
        Project::factory()->archived()->for($admin, 'owner')->create();

        $this->actingAs($admin, 'api')
            ->getJson(route('api.projects.index', ['status' => 'archivado']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'last_page', 'total']])
            ->assertJsonPath('counts.all', 4)
            ->assertJsonPath('counts.activo', 3)
            ->assertJsonPath('counts.archivado', 1);
    }
}
