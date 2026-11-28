<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AdminDetailAset extends Model
{
    use HasFactory;

    protected $table = 'detail_aset';
    protected $primaryKey = 'aset_id';
    protected $guarded = ['aset_id'];

    public function item()
    {
        return $this->belongsTo(AdminItem::class, 'item_id');
    }

    public function kategori()
    {
        return $this->belongsTo(AdminKategori::class, 'kategori_id');
    }

    public function cabang()
    {
        return $this->belongsTo(AdminCabang::class, 'cabang_id');
    }

    /**
     * Atur ukuran & margin QR Code hanya dari codingan di sini (tidak bisa diubah dari frontend).
     */
    public const QR_SIZE = 300;
    public const QR_MARGIN = 1;

    public function getKodeBarangAttribute(): string
    {
        $kode = $this->attributes['kode_barang'] ?? $this->attributes['kode_aset'] ?? '';
        $clean = strtoupper(trim((string) $kode));
        return $clean !== '' ? $clean : '0000';
    }

    // [KUIZ-QR] MODEL ADMIN: Generator QR Code SVG memakai library SimpleSoftwareIO\QrCode dengan isi teks $this->kode_barang
    public function qrSvg(int $size = self::QR_SIZE,
                          int $margin = self::QR_MARGIN): string
    {
        return (string) QrCode::format('svg')
            ->margin($margin)
            ->size($size)
            ->generate($this->kode_barang);
    }
}
