<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = ['user_id', 'laporan_id', 'tiket_id', 'pesan', 'dibaca_at'];

    protected function casts(): array
    {
        return ['dibaca_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function laporan()
    {
        return $this->belongsTo(Laporan::class);
    }

    public function tiket()
    {
        return $this->belongsTo(Tiket::class);
    }

    public static function kirim(int $userId, ?int $laporanId, string $pesan): self
    {
        return self::create(['user_id' => $userId, 'laporan_id' => $laporanId, 'pesan' => $pesan]);
    }

    /** Beri tahu pengurus di wilayah laporan dan semua admin bahwa ada laporan baru. */
    public static function laporanBaru(Laporan $laporan): void
    {
        $laporan->loadMissing('user');

        User::where('role', 'admin')
            ->orWhere(fn ($q) => $q->where('role', 'pengurus')->where('wilayah_id', $laporan->wilayah_id))
            ->get()
            ->each(fn (User $u) => self::kirim(
                $u->id,
                $laporan->id,
                "Laporan baru dari {$laporan->user->name}: {$laporan->judul}"
            ));
    }

    public static function kirimTiket(int $userId, int $tiketId, string $pesan): self
    {
        return self::create(['user_id' => $userId, 'tiket_id' => $tiketId, 'pesan' => $pesan]);
    }

    /** Beri tahu semua admin bahwa ada tiket keluhan baru. */
    public static function tiketBaru(Tiket $tiket): void
    {
        $tiket->loadMissing('user');

        User::where('role', 'admin')->get()->each(fn (User $u) => self::kirimTiket(
            $u->id,
            $tiket->id,
            "Tiket keluhan baru dari {$tiket->user->name}: {$tiket->judul}"
        ));
    }

    /** Balasan admin diberitahukan ke pembuat tiket; balasan pembuat tiket diberitahukan ke semua admin. */
    public static function tiketDibalas(Tiket $tiket, User $pengirim): void
    {
        if ($pengirim->role === 'admin') {
            self::kirimTiket(
                $tiket->user_id,
                $tiket->id,
                "Admin membalas tiket {$tiket->kode} \"{$tiket->judul}\" (status: {$tiket->status})."
            );

            return;
        }

        User::where('role', 'admin')->get()->each(fn (User $u) => self::kirimTiket(
            $u->id,
            $tiket->id,
            "{$pengirim->name} membalas tiket {$tiket->kode}: {$tiket->judul}"
        ));
    }
}
