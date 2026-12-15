@php $in = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600'; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Tiket keluhan</h1>
                <p class="mt-1 text-sm text-slate-500">Sampaikan keluhan atau pertanyaan kepada admin dan pantau jawabannya.</p>
            </div>
            <a href="{{ route('tiket.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buat tiket</a>
        </div>
    </x-slot>

    <x-alert />

    <form method="GET" class="mb-5 flex flex-wrap gap-3">
        <select name="status" class="{{ $in }}">
            <option value="">Semua status</option>
            @foreach (\App\Models\Tiket::STATUS as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Saring</button>
        @if (request()->filled('status'))
            <a href="{{ route('tiket.index') }}" class="px-2 py-2 text-sm text-slate-600 hover:underline">Atur ulang</a>
        @endif
    </form>

    <div class="space-y-4">
        @forelse ($tiket as $t)
            <a href="{{ route('tiket.show', $t) }}" class="block rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-emerald-300">
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$t->status" />
                    <x-prioritas-badge :prioritas="$t->prioritas" />
                    <span class="font-mono text-xs text-slate-500">{{ $t->kode }}</span>
                </div>
                <h2 class="mt-2 font-bold text-slate-900">{{ $t->judul }}</h2>
                <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $t->deskripsi }}</p>
                <p class="mt-3 text-xs text-slate-400">{{ $t->created_at->format('d/m/Y H:i') }} &middot; {{ $t->balasan_count }} balasan</p>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-3xl">🎫</p>
                <p class="mt-3 font-semibold text-slate-900">Belum ada tiket</p>
                <p class="mt-1 text-sm text-slate-500">Punya keluhan atau pertanyaan? Kirim tiket pertama Anda.</p>
                <a href="{{ route('tiket.create') }}" class="mt-5 inline-block rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buat tiket</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $tiket->links() }}</div>
</x-app-layout>
