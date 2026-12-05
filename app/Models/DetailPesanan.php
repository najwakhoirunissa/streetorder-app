<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;
    protected $guarded = [];

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Varian yang dipilih pada item ini (lewat tabel penghubung detail_varian)
    public function varian()
    {
        return $this->belongsToMany(
            VarianMenu::class, 'detail_varian', 'id_detail', 'id_varian', 'id_detail', 'id_varian'
        );
    }
}