<?php

namespace Tests\Feature;

use App\Models\Bid;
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

    public function test_pick_winner_twice_only_allows_one_winner(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $dev1 = User::factory()->create(['role' => 'developer']);
        $dev2 = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($owner);

        $bid1 = Bid::create([
            'project_id' => $project->id,
            'developer_id' => $dev1->id,
            'harga' => 2500000,
            'durasi' => 10,
            'proposal' => 'Proposal pertama.',
            'is_winner' => false,
        ]);

        $bid2 = Bid::create([
            'project_id' => $project->id,
            'developer_id' => $dev2->id,
            'harga' => 3000000,
            'durasi' => 12,
            'proposal' => 'Proposal kedua.',
            'is_winner' => false,
        ]);

        $this->actingAs($owner)
            ->post(route('bids.pick', [$project, $bid1]))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('success');

        $this->actingAs($owner)
            ->post(route('bids.pick', [$project, $bid2]))
            ->assertSessionHas('error', 'Pemenang untuk proyek ini sudah dipilih.');

        $this->assertSame(1, $project->bids()->where('is_winner', true)->count());
        $this->assertTrue($bid1->fresh()->is_winner);
        $this->assertFalse($bid2->fresh()->is_winner);
    }

    public function test_owner_cannot_edit_or_update_project_with_winner(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($owner);

        Bid::create([
            'project_id' => $project->id,
            'developer_id' => $developer->id,
            'harga' => 2500000,
            'durasi' => 10,
            'proposal' => 'Proposal pemenang.',
            'is_winner' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('projects.edit', $project))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('error', 'Proyek yang sudah memiliki pemenang tidak dapat diubah.');

        $this->actingAs($owner)
            ->put(route('projects.update', $project), [
                'judul' => 'Diubah Setelah Menang',
                'deskripsi' => 'Deskripsi baru.',
                'kategori' => 'Web',
                'budget_min' => 2000000,
                'budget_max' => 5000000,
                'batas_lelang' => now()->addDays(7)->format('Y-m-d'),
                'status' => 'terbuka',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('error', 'Proyek yang sudah memiliki pemenang tidak dapat diubah.');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'judul' => 'Sistem Informasi Akademik',
        ]);
    }

    public function test_delete_confirmation_page_requires_owner(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $otherKlien = User::factory()->create(['role' => 'klien']);
        $project = $this->createProject($owner);

        $this->actingAs($otherKlien)
            ->get(route('projects.confirm-delete', $project))
            ->assertStatus(403);

        $this->actingAs($owner)
            ->get(route('projects.confirm-delete', $project))
            ->assertStatus(200)
            ->assertSee($project->judul);
    }

    public function test_owner_cannot_destroy_project_with_winner(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($owner);

        Bid::create([
            'project_id' => $project->id,
            'developer_id' => $developer->id,
            'harga' => 2500000,
            'durasi' => 10,
            'proposal' => 'Proposal pemenang.',
            'is_winner' => true,
        ]);

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $project))
            ->assertSessionHas('error', 'Proyek yang sudah memiliki pemenang tidak dapat dihapus.');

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
