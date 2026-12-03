<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataStok extends Model
{
    use HasFactory;

    protected $table = 'data_stoks';

    protected $fillable = [
        'urutan',
        'nama_barang',
        'harga',
        'jumlah',
        'satuan',
        'keterangan',
        'foto_barang',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'jumlah' => 'integer',
        'harga' => 'float',
    ];
}
