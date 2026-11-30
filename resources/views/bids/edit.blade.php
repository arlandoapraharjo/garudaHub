@extends('layouts.app')

@section('title', 'Ubah Penawaran — ' . $project->judul)

@section('content')
<div class="mb-3">
    <a href="{{ route('projects.show', $project) }}" class="muted text-base">&larr; Kembali ke detail proyek</a>
</div>

<div class="panel max-w-form">
    <h1 class="mb-1">Ubah Penawaran</h1>
    <p class="muted text-sm mb-3">Proyek: <b>{{ $project->judul }}</b></p>

    <form method="POST" action="{{ route('bids.update', [$project, $bid]) }}">
        @csrf
        @method('PUT')

        <div class="row">
            <div>
                <label for="harga">Harga Penawaran (Rp)</label>
                <input type="number" id="harga" name="harga" min="1" value="{{ old('harga', $bid->harga) }}" required>
            </div>
            <div>
                <label for="durasi">Durasi (hari)</label>
                <input type="number" id="durasi" name="durasi" min="1" value="{{ old('durasi', $bid->durasi) }}" required>
            </div>
        </div>

        <label for="proposal">Proposal Penawaran</label>
        <textarea id="proposal" name="proposal" required>{{ old('proposal', $bid->proposal) }}</textarea>

        <div class="mt-4 flex-end gap-8">
            <a href="{{ route('projects.show', $project) }}" class="btn btn-sec">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
