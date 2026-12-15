@php
    $u = auth()->user();
    $notifAwal = [
        'belum' => $u->notifikasi()->whereNull('dibaca_at')->count(),
        'terakhir' => (int) $u->notifikasi()->max('id'),
        'urlCek' => route('notifikasi.cek'),
        'daftar' => $u->notifikasi()->latest()->take(6)->get()->map(fn ($n) => [
            'id' => $n->id,
            'pesan' => $n->pesan,
            'url' => route('notifikasi.baca', $n),
            'waktu' => $n->created_at->format('d/m H:i'),
            'dibaca' => (bool) $n->dibaca_at,
        ])->values(),
    ];
@endphp

<div x-data="notifikasi(@js($notifAwal))" @click.outside="buka = false" class="relative">
    <button type="button" @click="buka = !buka" aria-label="Notifikasi"
            class="relative rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
            :class="{ 'animate-bounce': bergetar }">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
        </svg>
        <span x-show="belum > 0" x-cloak x-text="belum > 9 ? '9+' : belum"
              class="absolute -right-0.5 -top-0.5 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white"></span>
    </button>

    {{-- Daftar notifikasi --}}
    <div x-show="buka" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-bold text-slate-900">Notifikasi</p>
            <button type="button" @click="alihSuara()" class="text-xs font-medium text-slate-500 hover:text-slate-800"
                    x-text="suara ? '🔔 Suara aktif' : '🔕 Suara mati'"></button>
        </div>

        <div class="max-h-80 overflow-y-auto">
            <template x-for="n in daftar" :key="n.id">
                <a :href="n.url" class="flex items-start gap-3 border-b border-slate-50 px-4 py-3 hover:bg-slate-50"
                   :class="{ 'bg-emerald-50/60': !n.dibaca }">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="n.dibaca ? 'bg-slate-300' : 'bg-emerald-500'"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-slate-800" :class="{ 'font-semibold': !n.dibaca }" x-text="n.pesan"></p>
                        <p class="mt-0.5 text-xs text-slate-400" x-text="n.waktu"></p>
                    </div>
                </a>
            </template>
            <p x-show="daftar.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
        </div>

        <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-4 py-2.5">
            <a href="{{ route('notifikasi.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat semua</a>
            <form action="{{ route('notifikasi.bacasemua') }}" method="POST">
                @csrf
                <button class="text-xs font-medium text-slate-600 hover:text-slate-900">Tandai semua dibaca</button>
            </form>
        </div>
    </div>

    {{-- Pop-up saat ada notifikasi baru --}}
    <div class="pointer-events-none fixed right-4 top-20 z-[70] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2">
        <template x-for="t in toast" :key="t.id">
            <a :href="t.url" x-init="$el.animate([{ opacity: 0, transform: 'translateY(-8px)' }, { opacity: 1, transform: 'none' }], { duration: 220 })"
               class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white p-4 shadow-xl">
                <span class="text-xl">🔔</span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-emerald-700">Notifikasi baru</p>
                    <p class="mt-0.5 text-sm text-slate-800" x-text="t.pesan"></p>
                </div>
                <button type="button" @click.prevent.stop="tutup(t.id)" aria-label="Tutup" class="text-lg leading-none text-slate-400 hover:text-slate-700">&times;</button>
            </a>
        </template>
    </div>
</div>

<script>
    function notifikasi(awal) {
        return {
            buka: false,
            belum: awal.belum,
            terakhir: awal.terakhir,
            daftar: awal.daftar,
            toast: [],
            bergetar: false,
            suara: true,
            sibuk: false,
            gagal: 0,
            timer: null,
            ctx: null,
            judulAsli: document.title,

            init() {
                try { this.suara = localStorage.getItem('notif-suara') !== 'off'; } catch (e) {}
                this.aturJudul();
                this.$watch('belum', () => this.aturJudul());
                document.addEventListener('visibilitychange', () => { if (!document.hidden) { this.cek(); } });
                this.jadwalkan(5000);
            },

            aturJudul() {
                document.title = (this.belum > 0 ? '(' + this.belum + ') ' : '') + this.judulAsli;
            },

            jadwalkan(ms) {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.cek(), ms);
            },

            // Tanya server tiap 5 detik. Berhenti sementara saat tab tidak aktif.
            async cek() {
                clearTimeout(this.timer);
                if (this.sibuk) { return; }
                if (document.hidden) { this.jadwalkan(5000); return; }

                this.sibuk = true;
                try {
                    const r = await fetch(awal.urlCek + '?setelah=' + this.terakhir, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    if (r.status === 401 || r.status === 419) { return; } // sesi habis, berhenti
                    if (!r.ok) { throw new Error('gagal'); }

                    const d = await r.json();
                    this.belum = d.belum;
                    this.terakhir = Math.max(this.terakhir, d.terakhir);

                    if (d.baru.length) {
                        d.baru.forEach(n => { this.daftar.unshift(n); this.munculkan(n); });
                        this.daftar = this.daftar.slice(0, 6);
                        this.bunyi();
                        this.getar();
                    }
                    this.gagal = 0;
                    this.jadwalkan(5000);
                } catch (e) {
                    this.gagal++;
                    this.jadwalkan(Math.min(5000 * (this.gagal + 1), 30000));
                } finally {
                    this.sibuk = false;
                }
            },

            munculkan(n) {
                this.toast.push({ id: n.id, pesan: n.pesan, url: n.url });
                setTimeout(() => this.tutup(n.id), 8000);
            },

            tutup(id) {
                this.toast = this.toast.filter(t => t.id !== id);
            },

            getar() {
                this.bergetar = true;
                setTimeout(() => { this.bergetar = false; }, 1200);
            },

            alihSuara() {
                this.suara = !this.suara;
                try { localStorage.setItem('notif-suara', this.suara ? 'on' : 'off'); } catch (e) {}
                if (this.suara) { this.bunyi(); }
            },

            bunyi() {
                if (!this.suara) { return; }
                try {
                    const AC = window.AudioContext || window.webkitAudioContext;
                    if (!AC) { return; }
                    this.ctx = this.ctx || new AC();
                    if (this.ctx.state === 'suspended') { this.ctx.resume(); }
                    const o = this.ctx.createOscillator();
                    const g = this.ctx.createGain();
                    const t = this.ctx.currentTime;
                    o.type = 'sine';
                    o.frequency.setValueAtTime(880, t);
                    o.frequency.setValueAtTime(1175, t + 0.12);
                    g.gain.setValueAtTime(0.0001, t);
                    g.gain.exponentialRampToValueAtTime(0.15, t + 0.02);
                    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.45);
                    o.connect(g);
                    g.connect(this.ctx.destination);
                    o.start(t);
                    o.stop(t + 0.45);
                } catch (e) { /* suara opsional, abaikan jika diblokir browser */ }
            }
        };
    }
</script>
