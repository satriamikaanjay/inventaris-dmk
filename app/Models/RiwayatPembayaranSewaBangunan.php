<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPembayaranSewaBangunan extends Model
{
    protected $table = 'riwayat_pembayaran_sewa_bangunans';

    protected $fillable = [
        'aset_id',
        'kode_aset',
        'nama_aset',
        'merk',
        'cabang_nama',
        'jenis_sewa',
        'kontrak_tahunan_terakhir',
        'kontrak_tahunan_selanjutnya',
        'ringkasan_perubahan',
        'user_id',
        'user_nama',
        'user_role',
    ];
}
