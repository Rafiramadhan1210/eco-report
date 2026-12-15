<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Notifikasi</h1>
                <p class="mt-1 text-sm text-slate-500">Laporan baru yang masuk dan pembaruan status laporan.</p>
            </div>
            @if (auth()->user()->notifikasi()->whereNull('dibaca_at')->exists())
                <form action="{{ route('notifikasi.bacasemua') }}" method="POST">
                    @csrf
                    <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
    </x-slot>

    <x-alert />

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        @forelse ($notifikasi as $n)
            <a href="{{ route('notifikasi.baca', $n) }}"
               class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 last:border-0 hover:bg-slate-50 {{ $n->dibaca_at ? '' : 'bg-emerald-50/60' }}">
                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $n->dibaca_at ? 'bg-slate-300' : 'bg-emerald-500' }}"></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm {{ $n->dibaca_at ? 'text-slate-600' : 'font-semibold text-slate-900' }}">{{ $n->pesan }}</p>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $n->created_at->format('d/m/Y H:i') }}</p>
                </div>
            </a>
        @empty
            <div class="px-6 py-14 text-center">
                <p class="text-3xl">🔔</p>
                <p class="mt-3 font-semibold text-slate-900">Belum ada notifikasi</p>
                <p class="mt-1 text-sm text-slate-500">Notifikasi akan muncul di sini dan di ikon lonceng.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-5">{{ $notifikasi->links() }}</div>
</x-app-layout>
