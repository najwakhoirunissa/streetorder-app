<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'batas_waktu' => 'datetime',
        'waktu_lunas' => 'datetime',
    ];
}