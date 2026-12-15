<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalasanTiket extends Model
{
    protected $table = 'balasan_tiket';

    protected $fillable = ['tiket_id', 'user_id', 'isi'];

    public function tiket()
    {
        return $this->belongsTo(Tiket::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
