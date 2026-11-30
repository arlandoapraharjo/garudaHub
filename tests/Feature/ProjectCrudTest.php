<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_klien_can_view_edit_form(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $project = $this->createProject($owner);

        $response = $this->actingAs($owner)->get(route('projects.edit', $project));

        $response->assertStatus(200);
        $response->assertSee($project->judul);
    }

    public function test_owner_klien_can_update_project(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $project = $this->createProject($owner);

        $response = $this->actingAs($owner)->put(route('projects.update', $project), [
            'judul' => 'Website E-Commerce Revisi',
            'deskripsi' => 'Deskripsi proyek yang sudah diperbarui.',
            'kategori' => 'Web',
            'budget_min' => 3000000,
            'budget_max' => 6000000,
            'batas_lelang' => now()->addDays(10)->format('Y-m-d'),
            'status' => 'ditutup',
        ]);

        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'judul' => 'Website E-Commerce Revisi',
            'status' => 'ditutup',
            'budget_min' => 3000000,
            'budget_max' => 6000000,
        ]);
    }

    public function test_owner_klien_can_delete_project(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $project = $this->createProject($owner);

        $response = $this->actingAs($owner)->delete(route('projects.destroy', $project));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_other_klien_cannot_edit_update_or_delete_someone_elses_project(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $otherKlien = User::factory()->create(['role' => 'klien']);
        $project = $this->createProject($owner);

        $this->actingAs($otherKlien)
            ->get(route('projects.edit', $project))
            ->assertStatus(403);

        $this->actingAs($otherKlien)
            ->put(route('projects.update', $project), [
                'judul' => 'Hijacked Title',
                'deskripsi' => 'Hijacked',
                'kategori' => 'Web',
                'budget_min' => 1000,
                'budget_max' => 2000,
                'batas_lelang' => now()->addDays(5)->format('Y-m-d'),
                'status' => 'terbuka',
            ])
            ->assertStatus(403);

        $this->actingAs($otherKlien)
            ->delete(route('projects.destroy', $project))
            ->assertStatus(403);

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'judul' => $project->judul]);
    }

    public function test_developer_cannot_edit_update_or_delete_project(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($owner);

        $this->actingAs($developer)->get(route('projects.edit', $project))->assertStatus(403);
        $this->actingAs($developer)->delete(route('projects.destroy', $project))->assertStatus(403);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    private function createProject(User $owner): Project
    {
        return Project::create([
            'client_id' => $owner->id,
            'judul' => 'Sistem Informasi Akademik',
            'deskripsi' => 'Pembuatan portal akademik mahasiswa.',
            'kategori' => 'Web',
            'budget_min' => 2000000,
            'budget_max' => 5000000,
            'batas_lelang' => now()->addDays(7),
            'status' => 'terbuka',
        ]);
    }
}
