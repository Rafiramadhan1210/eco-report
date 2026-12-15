@php $in = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600'; @endphp
<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-extrabold text-slate-900">Tiket keluhan</h1>
        <p class="mt-1 text-sm text-slate-500">Keluhan dan pertanyaan dari warga dan pengurus.</p>
    </x-slot>

    <x-alert />

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (\App\Models\Tiket::STATUS as $s)
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <x-status-badge :status="$s" />
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $ringkasan[$s] ?? 0 }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" class="mb-5 flex flex-wrap gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode atau judul" class="{{ $in }} w-full sm:w-64">
        <select name="status" class="{{ $in }}">
            <option value="">Semua status</option>
            @foreach (\App\Models\Tiket::STATUS as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <select name="prioritas" class="{{ $in }}">
            <option value="">Semua prioritas</option>
            @foreach (\App\Models\Tiket::PRIORITAS as $p)
                <option value="{{ $p }}" @selected(request('prioritas') === $p)>{{ $p }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Saring</button>
        @if (request()->hasAny(['q', 'status', 'prioritas']))
            <a href="{{ route('kelola.tiket') }}" class="px-2 py-2 text-sm text-slate-600 hover:underline">Atur ulang</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-semibold">Tiket</th>
                    <th class="px-4 py-3 font-semibold">Prioritas</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Balasan</th>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                    <th class="px-4 py-3 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tiket as $t)
                    <tr class="border-b border-slate-100 last:border-0">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $t->judul }}</p>
                            <p class="text-xs text-slate-500"><span class="font-mono">{{ $t->kode }}</span> &middot; oleh {{ $t->user->name }}</p>
                        </td>
                        <td class="px-4 py-3"><x-prioritas-badge :prioritas="$t->prioritas" /></td>
                        <td class="px-4 py-3"><x-status-badge :status="$t->status" /></td>
                        <td class="px-4 py-3">{{ $t->balasan_count }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $t->created_at->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('tiket.show', $t) }}" class="font-semibold text-emerald-700 hover:underline">Tinjau</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">Tidak ada tiket yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $tiket->links() }}</div>
</x-app-layout>
