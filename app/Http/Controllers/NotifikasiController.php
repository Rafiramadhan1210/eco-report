<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $notifikasi = $request->user()->notifikasi()->latest()->paginate(15);

        return view('notifikasi.index', compact('notifikasi'));
    }

    /**
     * Dipanggil otomatis oleh browser tiap beberapa detik.
     * Mengembalikan notifikasi yang belum dibaca dan lebih baru dari id "setelah".
     */
    public function cek(Request $request)
    {
        $user = $request->user();
        $setelah = (int) $request->query('setelah', 0);

        $baru = $user->notifikasi()
            ->where('id', '>', $setelah)
            ->whereNull('dibaca_at')
            ->oldest('id')->take(10)->get()
            ->map(fn (Notifikasi $n) => [
                'id' => $n->id,
                'pesan' => $n->pesan,
                'url' => route('notifikasi.baca', $n),
                'waktu' => $n->created_at->format('d/m H:i'),
                'dibaca' => false,
            ])->values();

        return response()->json([
            'belum' => $user->notifikasi()->whereNull('dibaca_at')->count(),
            'terakhir' => (int) $user->notifikasi()->max('id'),
            'baru' => $baru,
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);

        if (! $notifikasi->dibaca_at) {
            $notifikasi->update(['dibaca_at' => now()]);
        }

        $laporan = $notifikasi->laporan;

        if ($laporan && $laporan->bisaDilihat($request->user())) {
            return redirect()->route('laporan.show', $laporan);
        }

        $tiket = $notifikasi->tiket;

        if ($tiket && $tiket->bisaDilihat($request->user())) {
            return redirect()->route('tiket.show', $tiket);
        }

        return redirect()->route('notifikasi.index');
    }

    public function bacaSemua(Request $request)
    {
        $request->user()->notifikasi()->whereNull('dibaca_at')->update(['dibaca_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
