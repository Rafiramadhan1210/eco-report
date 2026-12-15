<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Laporan saya</h1>
                <p class="mt-1 text-sm text-slate-500">Pantau status setiap laporan yang pernah Anda kirim.</p>
            </div>
            <a href="{{ route('laporan.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buat laporan</a>
        </div>
    </x-slot>

    @unless (session('laporan_terkirim'))
        <x-alert />
    @endunless

    @if (session('laporan_terkirim'))
        @php($notif = session('laporan_terkirim'))
        <div
            x-data="{ buka: true }"
            x-show="buka"
            x-cloak
            x-init="$nextTick(() => $refs.tutupBtn?.focus())"
            x-effect="document.body.classList.toggle('overflow-hidden', buka)"
            @keydown.escape.window="buka = false"
            role="dialog"
            aria-modal="true"
            aria-labelledby="popup-laporan-judul"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                x-show="buka"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="buka = false"
                class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm"
            ></div>

            <div
                x-show="buka"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-2xl"
            >
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>

                <h2 id="popup-laporan-judul" class="mt-4 text-xl font-extrabold text-slate-900">
                    Laporan Berhasil Dikirim!
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    {{ $notif['pesan'] }}
                </p>
                @if (! empty($notif['judul']))
                    <p class="mt-3 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                        &ldquo;{{ $notif['judul'] }}&rdquo;
                    </p>
                @endif

                <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <button
                        type="button"
                        x-ref="tutupBtn"
                        @click="buka = false"
                        class="w-full rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 sm:w-auto"
                    >
                        Mengerti
                    </button>
                    @if (! empty($notif['id']))
                        <a
                            href="{{ route('laporan.show', $notif['id']) }}"
                            class="w-full rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto"
                        >
                            Lihat Detail
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="space-y-4">
        @forelse ($laporan as $l)
            <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row">
                @if ($l->foto_url)
                    <img src="{{ $l->foto_url }}" alt="" class="h-32 w-full rounded-xl object-cover sm:w-44">
                @else
                    <div class="grid h-32 w-full place-items-center rounded-xl bg-slate-100 text-3xl sm:w-44">📷</div>
                @endif
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$l->status" />
                        <span class="text-xs text-slate-500">{{ $l->jenis_masalah }} &middot; {{ $l->wilayah->nama_wilayah }}</span>
                    </div>
                    <h2 class="mt-2 font-bold text-slate-900">{{ $l->judul }}</h2>
                    <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $l->deskripsi }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                        <span class="text-xs text-slate-400">{{ $l->created_at->format('d/m/Y H:i') }}</span>
                        <a href="{{ route('laporan.show', $l) }}" class="font-semibold text-emerald-700 hover:underline">Lihat detail</a>
                        @if ($l->status === 'Baru')
                            <a href="{{ route('laporan.edit', $l) }}" class="font-medium text-sky-700 hover:underline">Ubah</a>
                            <form action="{{ route('laporan.destroy', $l) }}" method="POST" onsubmit="return confirm('Batalkan laporan ini?')">
                                @csrf @method('DELETE')
                                <button class="font-medium text-rose-600 hover:underline">Batalkan</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-3xl">🌱</p>
                <p class="mt-3 font-semibold text-slate-900">Belum ada laporan</p>
                <p class="mt-1 text-sm text-slate-500">Lihat masalah di sekitar Anda? Kirim laporan pertama sekarang.</p>
                <a href="{{ route('laporan.create') }}" class="mt-5 inline-block rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buat laporan</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $laporan->links() }}</div>
</x-app-layout>
