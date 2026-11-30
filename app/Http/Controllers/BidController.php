<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BidController extends Controller
{
    /**
     * Store a newly created bid for a project.
     */
    public function store(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();

        // Validasi status proyek
        if (! $project->isOpen()) {
            return back()->with('error', 'Lelang untuk proyek ini sudah ditutup.');
        }

        // Cek penawaran ganda
        $alreadyBid = $project->bids()->where('developer_id', $user->id)->exists();
        if ($alreadyBid) {
            return back()->with('error', 'Anda sudah mengajukan penawaran untuk proyek ini.');
        }

        $validated = $this->validateBidData($request);

        $project->bids()->create([
            'developer_id' => $user->id,
            'harga' => $validated['harga'],
            'durasi' => $validated['durasi'],
            'proposal' => $validated['proposal'],
            'is_winner' => false,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Penawaran Anda berhasil diajukan.');
    }

    /**
     * Show the form for editing the developer's bid.
     */
    public function edit(Request $request, Project $project, Bid $bid): View|RedirectResponse
    {
        if ($redirect = $this->ensureBidModifiable($request, $project, $bid)) {
            return $redirect;
        }

        return view('bids.edit', compact('project', 'bid'));
    }

    /**
     * Update the developer's bid in storage.
     */
    public function update(Request $request, Project $project, Bid $bid): RedirectResponse
    {
        if ($redirect = $this->ensureBidModifiable($request, $project, $bid)) {
            return $redirect;
        }

        $validated = $this->validateBidData($request);
        $bid->update($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Penawaran Anda berhasil diperbarui.');
    }

    /**
     * Withdraw (delete) the developer's bid from storage.
     */
    public function destroy(Request $request, Project $project, Bid $bid): RedirectResponse
    {
        if ($redirect = $this->ensureBidModifiable($request, $project, $bid)) {
            return $redirect;
        }

        $bid->delete();

        return redirect()->route('projects.show', $project)
            ->with('success', 'Penawaran Anda berhasil ditarik.');
    }

    /**
     * Pick a winning bid (Client only) using database transaction.
     */
    public function pickWinner(Request $request, Project $project, Bid $bid): RedirectResponse
    {
        $user = $request->user();

        // Otorisasi: hanya pemilik proyek
        if ($project->client_id !== $user->id) {
            abort(403, 'Anda bukan pemilik proyek ini.');
        }

        // Pastikan bid milik proyek ini
        if ($bid->project_id !== $project->id) {
            abort(404, 'Penawaran tidak ditemukan pada proyek ini.');
        }

        // Pastikan pemenang hanya dipilih sekali
        if ($project->bids()->where('is_winner', true)->exists()) {
            return back()->with('error', 'Pemenang untuk proyek ini sudah dipilih.');
        }

        if ($project->status !== 'terbuka') {
            return back()->with('error', 'Proyek ini sudah ditutup.');
        }

        // Transaksi database untuk menjamin integritas data
        DB::transaction(function () use ($project, $bid) {
            $bid->update(['is_winner' => true]);
            $project->update(['status' => 'ditutup']);
        });

        return redirect()->route('projects.show', $project)
            ->with('success', 'Pemenang lelang berhasil dipilih; status proyek telah ditutup.');
    }

    /**
     * Validate bid input consistently across store and update.
     *
     * @return array<string, mixed>
     */
    private function validateBidData(Request $request): array
    {
        return $request->validate([
            'harga' => ['required', 'integer', 'min:1'],
            'durasi' => ['required', 'integer', 'min:1'],
            'proposal' => ['required', 'string', 'max:5000'],
        ], [
            'harga.required' => 'Harga penawaran wajib diisi.',
            'harga.min' => 'Harga penawaran minimal Rp 1.',
            'durasi.required' => 'Durasi pengerjaan wajib diisi.',
            'durasi.min' => 'Durasi minimal 1 hari.',
            'proposal.required' => 'Proposal penawaran wajib diisi.',
        ]);
    }

    /**
     * Ensure bid belongs to project, user owns bid, and bid can still be modified.
     */
    private function ensureBidModifiable(Request $request, Project $project, Bid $bid): ?RedirectResponse
    {
        if ($bid->project_id !== $project->id) {
            abort(404, 'Penawaran tidak ditemukan pada proyek ini.');
        }

        if ($bid->developer_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola penawaran ini.');
        }

        if ($bid->is_winner) {
            return redirect()->route('projects.show', $project)
                ->with('error', 'Penawaran yang sudah menjadi pemenang tidak dapat diubah atau ditarik.');
        }

        if ($project->winningBid() !== null) {
            return redirect()->route('projects.show', $project)
                ->with('error', 'Pemenang untuk proyek ini sudah dipilih; penawaran tidak dapat diubah atau ditarik.');
        }

        if (! $project->isOpen()) {
            return redirect()->route('projects.show', $project)
                ->with('error', 'Lelang proyek sudah ditutup; penawaran tidak dapat diubah atau ditarik.');
        }

        return null;
    }
}
