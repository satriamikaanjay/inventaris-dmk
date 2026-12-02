<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranKendaraan extends Model
{
    protected $table = 'pembayaran_kendaraans';

    protected $fillable = [
        'aset_id',
        'pajak_tahunan_terakhir',
        'pajak_tahunan_selanjutnya',
        'pajak_5_tahunan_terakhir',
        'pajak_5_tahunan_selanjutnya',
        'kir_terakhir',
        'kir_selanjutnya',
        'updated_by',
    ];

    public function detailAset()
    {
        return $this->belongsTo(DetailAset::class, 'aset_id', 'aset_id');
    }
}
