<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VarianMenu extends Model
{
    protected $table = 'varian_menu';
    protected $primaryKey = 'id_varian';
    public $timestamps = false;
    protected $guarded = [];
}