<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BidCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_developer_can_view_edit_and_update_own_bid(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($client);
        $bid = $this->createBid($project, $developer);

        $this->actingAs($developer)
            ->get(route('bids.edit', [$project, $bid]))
            ->assertStatus(200)
            ->assertSee($bid->proposal);

        $response = $this->actingAs($developer)->put(route('bids.update', [$project, $bid]), [
            'harga' => 4200000,
            'durasi' => 21,
            'proposal' => 'Proposal penawaran yang sudah diperbarui.',
        ]);

        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bids', [
            'id' => $bid->id,
            'harga' => 4200000,
            'durasi' => 21,
            'proposal' => 'Proposal penawaran yang sudah diperbarui.',
        ]);
    }

    public function test_other_developer_cannot_edit_update_or_withdraw_another_developers_bid(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $ownerDev = User::factory()->create(['role' => 'developer']);
        $otherDev = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($client);
        $bid = $this->createBid($project, $ownerDev);

        $this->actingAs($otherDev)
            ->get(route('bids.edit', [$project, $bid]))
            ->assertStatus(403);

        $this->actingAs($otherDev)
            ->put(route('bids.update', [$project, $bid]), [
                'harga' => 1000000,
                'durasi' => 5,
                'proposal' => 'Dibajak.',
            ])
            ->assertStatus(403);

        $this->actingAs($otherDev)
            ->delete(route('bids.destroy', [$project, $bid]))
            ->assertStatus(403);

        $this->assertDatabaseHas('bids', ['id' => $bid->id, 'harga' => $bid->harga]);
    }

    public function test_klien_cannot_edit_update_or_withdraw_developer_bid(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($client);
        $bid = $this->createBid($project, $developer);

        $this->actingAs($client)->get(route('bids.edit', [$project, $bid]))->assertStatus(403);
        $this->actingAs($client)->put(route('bids.update', [$project, $bid]), [
            'harga' => 1000000,
            'durasi' => 5,
            'proposal' => 'Tidak diizinkan.',
        ])->assertStatus(403);
        $this->actingAs($client)->delete(route('bids.destroy', [$project, $bid]))->assertStatus(403);

        $this->assertDatabaseHas('bids', ['id' => $bid->id]);
    }

    public function test_guest_is_redirected_to_login_on_bid_crud(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($client);
        $bid = $this->createBid($project, $developer);

        $this->get(route('bids.edit', [$project, $bid]))->assertRedirect(route('login'));
        $this->put(route('bids.update', [$project, $bid]), [
            'harga' => 1000000,
            'durasi' => 5,
            'proposal' => 'Guest.',
        ])->assertRedirect(route('login'));
        $this->delete(route('bids.destroy', [$project, $bid]))->assertRedirect(route('login'));
    }

    public function test_bid_cannot_be_modified_or_withdrawn_after_winner_picked_or_project_closed(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $dev1 = User::factory()->create(['role' => 'developer']);
        $dev2 = User::factory()->create(['role' => 'developer']);

        // Case 1: Another bid won and project closed
        $projectWithWinner = $this->createProject($client);
        $winningBid = $this->createBid($projectWithWinner, $dev1, true);
        $losingBid = $this->createBid($projectWithWinner, $dev2, false);
        $projectWithWinner->update(['status' => 'ditutup']);

        $this->actingAs($dev2)
            ->put(route('bids.update', [$projectWithWinner, $losingBid]), [
                'harga' => 123456,
                'durasi' => 3,
                'proposal' => 'Terlambat.',
            ])
            ->assertRedirect(route('projects.show', $projectWithWinner))
            ->assertSessionHas('error');

        $this->actingAs($dev2)
            ->delete(route('bids.destroy', [$projectWithWinner, $losingBid]))
            ->assertRedirect(route('projects.show', $projectWithWinner))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bids', ['id' => $losingBid->id, 'harga' => 3000000]);

        // Case 2: Project closed without winner (deadline passed)
        $expiredProject = Project::create([
            'client_id' => $client->id,
            'judul' => 'Proyek Kedaluwarsa',
            'deskripsi' => 'Sudah lewat batas lelang.',
            'kategori' => 'Web',
            'budget_min' => 1000000,
            'budget_max' => 4000000,
            'batas_lelang' => now()->subDay(),
            'status' => 'terbuka',
        ]);
        $expiredBid = $this->createBid($expiredProject, $dev1);

        $this->actingAs($dev1)
            ->get(route('bids.edit', [$expiredProject, $expiredBid]))
            ->assertRedirect(route('projects.show', $expiredProject))
            ->assertSessionHas('error');

        $this->actingAs($dev1)
            ->delete(route('bids.destroy', [$expiredProject, $expiredBid]))
            ->assertRedirect(route('projects.show', $expiredProject))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bids', ['id' => $expiredBid->id]);
    }

    public function test_developer_can_withdraw_own_bid_on_open_project(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($client);
        $bid = $this->createBid($project, $developer);

        $response = $this->actingAs($developer)->delete(route('bids.destroy', [$project, $bid]));

        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('bids', ['id' => $bid->id]);
    }

    public function test_winning_bid_cannot_be_withdrawn(): void
    {
        $client = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = $this->createProject($client);
        $winningBid = $this->createBid($project, $developer, true);

        $this->actingAs($developer)
            ->delete(route('bids.destroy', [$project, $winningBid]))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bids', ['id' => $winningBid->id, 'is_winner' => true]);
    }

    private function createProject(User $client): Project
    {
        return Project::create([
            'client_id' => $client->id,
            'judul' => 'Aplikasi Portal Kampus',
            'deskripsi' => 'Portal informasi mahasiswa.',
            'kategori' => 'Web',
            'budget_min' => 2000000,
            'budget_max' => 5000000,
            'batas_lelang' => now()->addDays(5),
            'status' => 'terbuka',
        ]);
    }

    private function createBid(Project $project, User $developer, bool $isWinner = false): Bid
    {
        return Bid::create([
            'project_id' => $project->id,
            'developer_id' => $developer->id,
            'harga' => 3000000,
            'durasi' => 14,
            'proposal' => 'Siap mengerjakan proyek dengan Laravel.',
            'is_winner' => $isWinner,
        ]);
    }
}
