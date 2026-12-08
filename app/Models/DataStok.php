<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DataStok extends Model
{
    use HasFactory;

    /** Batas fallback lama apabila satuan barang belum diketahui. */
    public const BATAS_STOK_MENIPIS = 5;

    protected $table = 'data_stoks';

    protected $fillable = [
        'urutan',
        'nama_barang',
        'harga',
        'jumlah',
        'satuan',
        'batas_restok',
        'satuan_besar',
        'keterangan',
        'foto_barang',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'jumlah' => 'integer',
        'batas_restok' => 'integer',
        'harga' => 'float',
    ];

    public static function punyaKolomHarga(): bool
    {
        return Schema::hasTable('data_stoks') && Schema::hasColumn('data_stoks', 'harga');
    }

    public static function pastikanKolomBatasRestok(): void
    {
        try {
            if (! Schema::hasTable('data_stoks')) {
                return;
            }
            $perluBatas = ! Schema::hasColumn('data_stoks', 'batas_restok');
            $perluLabel = ! Schema::hasColumn('data_stoks', 'satuan_besar');
            if ($perluBatas || $perluLabel) {
                Schema::table('data_stoks', function (Blueprint $table) use ($perluBatas, $perluLabel) {
                    if ($perluBatas) {
                        $table->unsignedInteger('batas_restok')->nullable()->after('satuan');
                    }
                    if ($perluLabel) {
                        $table->string('satuan_besar', 100)->nullable()->after('satuan');
                    }
                });
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Aturan default pengingat restok berdasarkan sisa 1 satuan terbesar:
     * - Lakban DMK   : 1 Dus = 54 Roll
     * - Lakban lain  : 1 Dus = 72 Roll
     * - Thermal Label: 1 Dus = 20 Roll
     * - Wrapping     : 1 Dus = 6 Roll
     * - Kertas (Rim) : 1 Dus = 5 Rim
     * - Botol        : 1 Dus = 12 Botol
     * - Satuan besar (Ball, Ikat, Dus, Box, dll.): sisa 1 satuan terbesar = 1
     *
     * @return array{batas_restok: int, satuan_besar: string}
     */
    public static function aturanRestokDefault(?string $namaBarang, ?string $satuan): array
    {
        $nama = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $namaBarang)), 'UTF-8');
        $sat = trim((string) ($satuan ?? ''));
        $satLower = mb_strtolower($sat, 'UTF-8');

        if ($nama !== '' && str_contains($nama, 'lakban')) {
            if (str_contains($nama, 'dmk')) {
                return ['batas_restok' => 54, 'satuan_besar' => '1 Dus'];
            }

            return ['batas_restok' => 72, 'satuan_besar' => '1 Dus'];
        }

        if ($nama !== '' && str_contains($nama, 'thermal') && str_contains($nama, 'label')) {
            return ['batas_restok' => 20, 'satuan_besar' => '1 Dus'];
        }

        if ($nama !== '' && (str_contains($nama, 'wrapping') || str_contains($nama, 'stretch'))) {
            return ['batas_restok' => 6, 'satuan_besar' => '1 Dus'];
        }

        if ($nama !== '' && (str_contains($nama, 'stripping') || str_contains($nama, 'strapping'))) {
            return ['batas_restok' => 2, 'satuan_besar' => '1 Ball'];
        }

        if ($nama !== '' && str_contains($nama, 'plastik buah')) {
            return ['batas_restok' => 5, 'satuan_besar' => '1 Pak'];
        }

        if ($nama !== '' && str_contains($nama, 'paku') && in_array($satLower, ['kg', 'kilo', 'kilogram'], true)) {
            return ['batas_restok' => 5, 'satuan_besar' => '1 Dus'];
        }

        if ($satLower === 'rim') {
            return ['batas_restok' => 5, 'satuan_besar' => '1 Dus'];
        }

        if ($satLower === 'botol') {
            return ['batas_restok' => 12, 'satuan_besar' => '1 Dus'];
        }

        if ($satLower === 'pcs') {
            return ['batas_restok' => 12, 'satuan_besar' => '1 Pak'];
        }

        if ($sat === '' || $sat === '-') {
            return ['batas_restok' => 1, 'satuan_besar' => '1 Dus'];
        }

        return ['batas_restok' => 1, 'satuan_besar' => '1 '.$sat];
    }

    public function batasRestokEfektif(): int
    {
        $tersimpan = $this->attributes['batas_restok'] ?? null;
        if ($tersimpan !== null && (int) $tersimpan >= 1) {
            return (int) $tersimpan;
        }

        return self::aturanRestokDefault($this->nama_barang, $this->satuan)['batas_restok'];
    }

    public function labelSatuanBesarEfektif(): string
    {
        $tersimpan = trim((string) ($this->attributes['satuan_besar'] ?? ''));
        if ($tersimpan !== '') {
            return $tersimpan;
        }

        return self::aturanRestokDefault($this->nama_barang, $this->satuan)['satuan_besar'];
    }

    public function deskripsiBatasRestok(): string
    {
        $batas = $this->batasRestokEfektif();
        $label = $this->labelSatuanBesarEfektif();
        $sat = trim((string) ($this->satuan ?? ''));

        if ($sat === '' || $sat === '-') {
            return $batas > 1 ? "{$label} ({$batas})" : $label;
        }

        if ($batas === 1 && mb_strtolower($label, 'UTF-8') === mb_strtolower('1 '.$sat, 'UTF-8')) {
            return '1 '.$sat;
        }

        return "{$label} ({$batas} {$sat})";
    }

    public function perluRestok(): bool
    {
        return ((int) $this->jumlah) <= $this->batasRestokEfektif();
    }
}
