<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Tiket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TiketController extends Controller
{
    public function index(Request $request)
    {
        $tiket = Tiket::withCount('balasan')
            ->where('user_id', $request->user()->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(8)->withQueryString();

        return view('tiket.index', compact('tiket'));
    }

    public function create()
    {
        return view('tiket.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'prioritas' => ['required', Rule::in(Tiket::PRIORITAS)],
            'deskripsi' => 'required|string|min:10|max:3000',
        ], [
            'judul.required' => 'Judul keluhan wajib diisi.',
            'judul.max' => 'Judul maksimal 255 karakter.',
            'prioritas.required' => 'Pilih tingkat prioritas.',
            'prioritas.in' => 'Tingkat prioritas tidak valid.',
            'deskripsi.required' => 'Isi keluhan wajib diisi.',
            'deskripsi.min' => 'Isi keluhan minimal 10 karakter.',
            'deskripsi.max' => 'Isi keluhan maksimal 3000 karakter.',
        ]);

        $tiket = Tiket::create($data + [
            'user_id' => $request->user()->id,
            'kode' => Tiket::buatKode(),
            'status' => 'Baru',
        ]);

        Notifikasi::tiketBaru($tiket);

        return redirect()->route('tiket.show', $tiket)
            ->with('success', "Tiket {$tiket->kode} berhasil dikirim dan menunggu ditanggapi admin.");
    }

    public function show(Request $request, Tiket $tiket)
    {
        abort_unless($tiket->bisaDilihat($request->user()), 403, 'Anda tidak memiliki akses ke tiket ini.');

        $tiket->load(['user', 'balasan.user']);

        return view('tiket.show', compact('tiket'));
    }

    public function balas(Request $request, Tiket $tiket)
    {
        $user = $request->user();

        abort_unless($tiket->bisaDilihat($user), 403, 'Anda tidak memiliki akses ke tiket ini.');

        $data = $request->validate([
            'isi' => 'required|string|max:2000',
            'status' => [$user->role === 'admin' ? 'required' : 'nullable', Rule::in(Tiket::STATUS)],
        ], [
            'isi.required' => 'Balasan tidak boleh kosong.',
            'isi.max' => 'Balasan maksimal 2000 karakter.',
            'status.required' => 'Pilih status tiket.',
            'status.in' => 'Status tiket tidak valid.',
        ]);

        $tiket->balasan()->create(['user_id' => $user->id, 'isi' => $data['isi']]);

        if ($user->role === 'admin') {
            $tiket->update([
                'status' => $data['status'],
                'selesai_at' => $data['status'] === 'Selesai' ? now() : null,
            ]);
        }

        Notifikasi::tiketDibalas($tiket, $user);

        return back()->with('success', 'Balasan terkirim.');
    }
}
