<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPembayaranKendaraan extends Model
{
    protected $table = 'riwayat_pembayaran_kendaraans';

    protected $fillable = [
        'aset_id',
        'kode_aset',
        'nama_aset',
        'merk',
        'cabang_nama',
        'pajak_tahunan_terakhir',
        'pajak_tahunan_selanjutnya',
        'pajak_5_tahunan_terakhir',
        'pajak_5_tahunan_selanjutnya',
        'kir_terakhir',
        'kir_selanjutnya',
        'ringkasan_perubahan',
        'user_id',
        'user_nama',
        'user_role',
    ];
}
