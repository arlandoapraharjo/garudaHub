@extends('layouts.app')

@section('title', 'Konfirmasi Hapus Proyek')

@section('content')
<div class="mb-3">
    <a href="{{ route('projects.show', $project) }}" class="muted text-base">&larr; Kembali ke detail proyek</a>
</div>

<div class="panel max-w-form">
    <h1 class="mb-2">Konfirmasi Hapus Proyek</h1>
    <p class="text-base mb-3">
        Anda akan menghapus proyek berikut secara permanen:
    </p>

    <div class="p-3 border rounded bg-subtle mb-3">
        <div class="text-lg bold mb-1">{{ $project->judul }}</div>
        <div class="muted text-sm">
            Kategori: <b>{{ $project->kategori }}</b> &bull;
            Penawaran masuk: <b>{{ $project->bids_count }}</b> &bull;
            Ulasan rating: <b>{{ $project->ratings_count }}</b>
        </div>
    </div>

    <div class="alert err mb-4">
        <strong>Peringatan:</strong> Menghapus proyek ini akan ikut menghapus seluruh data penawaran dan rating yang terkait secara permanen dan tidak dapat dikembalikan.
    </div>

    <div class="flex-end gap-8">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-sec">Batal</a>
        <form method="POST" action="{{ route('projects.destroy', $project) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="danger">Ya, Hapus Proyek</button>
        </form>
    </div>
</div>
@endsection
