<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranSewaBangunan extends Model
{
    protected $table = 'pembayaran_sewa_bangunans';

    protected $fillable = [
        'aset_id',
        'jenis_sewa',
        'kontrak_tahunan_terakhir',
        'kontrak_tahunan_selanjutnya',
        'updated_by',
    ];

    public function detailAset()
    {
        return $this->belongsTo(DetailAset::class, 'aset_id', 'aset_id');
    }
}
