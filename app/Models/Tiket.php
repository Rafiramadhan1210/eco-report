<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tiket extends Model
{
    public const STATUS = ['Baru', 'Diproses', 'Selesai', 'Ditolak'];

    public const PRIORITAS = ['Rendah', 'Sedang', 'Tinggi'];

    protected $table = 'tiket';

    protected $fillable = ['user_id', 'kode', 'judul', 'deskripsi', 'status', 'prioritas', 'selesai_at'];

    protected function casts(): array
    {
        return ['selesai_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function balasan()
    {
        return $this->hasMany(BalasanTiket::class)->oldest();
    }

    public function bisaDilihat(User $u): bool
    {
        return $u->role === 'admin' || $this->user_id === $u->id;
    }

    public static function buatKode(): string
    {
        do {
            $kode = 'TKT' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::where('kode', $kode)->exists());

        return $kode;
    }
}
