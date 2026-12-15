@php
    $u = auth()->user();
    $admin = $u->role === 'admin';
    $in = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600';
    $kembali = $admin ? route('kelola.tiket') : route('tiket.index');
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ $kembali }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke daftar tiket</a>
    </x-slot>

    <x-alert />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$tiket->status" />
                    <x-prioritas-badge :prioritas="$tiket->prioritas" />
                    <span class="font-mono text-xs text-slate-500">{{ $tiket->kode }}</span>
                </div>
                <h1 class="mt-3 text-2xl font-extrabold text-slate-900">{{ $tiket->judul }}</h1>
                <p class="mt-4 whitespace-pre-line leading-relaxed text-slate-700">{{ $tiket->deskripsi }}</p>
            </article>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-bold text-slate-900">Balasan ({{ $tiket->balasan->count() }})</h2>

                <div class="mt-4 space-y-4">
                    @forelse ($tiket->balasan as $b)
                        <div class="rounded-xl p-4 {{ $b->user->role === 'admin' ? 'bg-emerald-50' : 'bg-slate-50' }}">
                            <div class="text-sm">
                                <span class="font-semibold text-slate-900">{{ $b->user->name }}</span>
                                <span class="ml-1 rounded bg-white px-1.5 py-0.5 text-xs capitalize text-slate-500">{{ $b->user->role }}</span>
                                <span class="ml-1 text-xs text-slate-400">{{ $b->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $b->isi }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada balasan.</p>
                    @endforelse
                </div>

                <form action="{{ route('tiket.balas', $tiket) }}" method="POST" class="mt-5 space-y-3">
                    @csrf
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="isi">Tulis balasan</label>
                        <textarea id="isi" name="isi" rows="3" class="{{ $in }}" placeholder="Tulis balasan...">{{ old('isi') }}</textarea>
                        @error('isi') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($admin)
                        <div class="max-w-xs">
                            <label class="text-sm font-medium text-slate-700" for="status">Status tiket</label>
                            <select id="status" name="status" class="{{ $in }}">
                                @foreach (\App\Models\Tiket::STATUS as $s)
                                    <option value="{{ $s }}" @selected(old('status', $tiket->status) === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Kirim balasan</button>
                </form>
            </section>
        </div>

        <aside>
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-bold text-slate-900">Informasi tiket</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Pengirim</dt><dd class="font-medium">{{ $tiket->user->name }}</dd></div>
                    <div><dt class="text-slate-500">Dikirim</dt><dd class="font-medium">{{ $tiket->created_at->format('d/m/Y H:i') }}</dd></div>
                    @if ($tiket->selesai_at)
                        <div><dt class="text-slate-500">Diselesaikan</dt><dd class="font-medium">{{ $tiket->selesai_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                </dl>
            </section>
        </aside>
    </div>
</x-app-layout>
