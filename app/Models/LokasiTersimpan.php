<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiTersimpan extends Model
{
    protected $table = 'lokasi_tersimpan';

    protected $fillable = ['user_id', 'name', 'address', 'place_id', 'lat', 'lng'];

    protected $visible = ['id', 'name', 'address', 'place_id', 'lat', 'lng'];

    protected $casts = ['lat' => 'double', 'lng' => 'double'];
}
