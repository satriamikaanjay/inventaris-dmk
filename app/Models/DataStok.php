<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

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

    /**
     * Auto deploy di server tidak menjalankan migrate, sehingga kolom harga bisa saja belum ada.
     */
    public static function punyaKolomHarga(): bool
    {
        return Schema::hasColumn('data_stoks', 'harga');
    }
}
