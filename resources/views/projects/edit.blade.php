@extends('layouts.app')

@section('title', 'Edit Proyek — ' . $project->judul)

@section('content')
<div class="mb-3">
    <a href="{{ route('projects.show', $project) }}" class="muted text-base">&larr; Kembali ke detail proyek</a>
</div>

<div class="panel max-w-form">
    <h1 class="mb-3">Edit Proyek</h1>

    <form method="POST" action="{{ route('projects.update', $project) }}">
        @csrf
        @method('PUT')

        <label for="judul">Judul Proyek</label>
        <input type="text" id="judul" name="judul" value="{{ old('judul', $project->judul) }}" required maxlength="200">

        <div class="row">
            <div>
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" required>
                    <option value="">Pilih kategori...</option>
                    @foreach(['Web', 'Mobile', 'Desain', 'Data', 'AI'] as $cat)
                        <option value="{{ $cat }}" {{ old('kategori', $project->kategori) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status">Status Lelang</label>
                <select id="status" name="status" required>
                    <option value="terbuka" {{ old('status', $project->status) === 'terbuka' ? 'selected' : '' }}>Terbuka</option>
                    <option value="ditutup" {{ old('status', $project->status) === 'ditutup' ? 'selected' : '' }}>Ditutup</option>
                </select>
            </div>
        </div>

        <label for="deskripsi">Deskripsi Kebutuhan</label>
        <textarea id="deskripsi" name="deskripsi" required>{{ old('deskripsi', $project->deskripsi) }}</textarea>

        <div class="row">
            <div>
                <label for="budget_min">Budget Minimum (Rp)</label>
                <input type="number" id="budget_min" name="budget_min" min="0" value="{{ old('budget_min', $project->budget_min) }}" required>
            </div>
            <div>
                <label for="budget_max">Budget Maksimum (Rp)</label>
                <input type="number" id="budget_max" name="budget_max" min="0" value="{{ old('budget_max', $project->budget_max) }}" required>
            </div>
            <div>
                <label for="batas_lelang">Batas Waktu Lelang</label>
                <input type="date" id="batas_lelang" name="batas_lelang" value="{{ old('batas_lelang', $project->batas_lelang->format('Y-m-d')) }}" required>
            </div>
        </div>

        <div class="mt-4 flex-end gap-8">
            <a href="{{ route('projects.show', $project) }}" class="btn btn-sec">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
