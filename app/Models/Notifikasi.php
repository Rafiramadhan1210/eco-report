<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = ['user_id', 'laporan_id', 'pesan', 'dibaca_at'];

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
}
