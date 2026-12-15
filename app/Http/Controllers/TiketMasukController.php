<?php

namespace App\Http\Controllers;

use App\Models\Tiket;
use Illuminate\Http\Request;

class TiketMasukController extends Controller
{
    public function index(Request $request)
    {
        $tiket = Tiket::with('user')->withCount('balasan')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('prioritas'), fn ($q) => $q->where('prioritas', $request->prioritas))
            ->when($request->filled('q'), fn ($q) => $q->where(
                fn ($w) => $w->where('kode', 'like', '%' . $request->q . '%')
                    ->orWhere('judul', 'like', '%' . $request->q . '%')
            ))
            ->latest()->paginate(10)->withQueryString();

        $ringkasan = Tiket::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('kelola.tiket', compact('tiket', 'ringkasan'));
    }
}
