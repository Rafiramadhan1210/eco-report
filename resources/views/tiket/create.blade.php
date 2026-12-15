@php $in = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600'; @endphp
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('tiket.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar tiket</a>
        <h1 class="mt-2 text-xl font-extrabold text-slate-900">Buat tiket keluhan</h1>
    </x-slot>

    <form action="{{ route('tiket.store') }}" method="POST" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        <div>
            <label class="text-sm font-medium text-slate-700" for="judul">Judul keluhan</label>
            <input id="judul" name="judul" type="text" maxlength="255" value="{{ old('judul') }}" class="{{ $in }}" placeholder="Contoh: Lokasi laporan saya salah">
            @error('judul') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm font-medium text-slate-700" for="prioritas">Prioritas</label>
            <select id="prioritas" name="prioritas" class="{{ $in }}">
                <option value="">Pilih prioritas</option>
                @foreach (\App\Models\Tiket::PRIORITAS as $p)
                    <option value="{{ $p }}" @selected(old('prioritas') === $p)>{{ $p }}</option>
                @endforeach
            </select>
            @error('prioritas') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm font-medium text-slate-700" for="deskripsi">Isi keluhan</label>
            <textarea id="deskripsi" name="deskripsi" rows="6" class="{{ $in }}" placeholder="Jelaskan keluhan atau pertanyaan Anda selengkap mungkin.">{{ old('deskripsi') }}</textarea>
            @error('deskripsi') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3">
            <button class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Kirim tiket</button>
            <a href="{{ route('tiket.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
        </div>
    </form>
</x-app-layout>
