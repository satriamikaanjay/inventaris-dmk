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

    private static bool $stokResmiSudahDiselaraskan = false;

    /**
     * Normalisasi nama & penggabungan item Data Stok resmi:
     * 1. Aqua & Cleo (Galon Aqua, Galon Cleo, Aqua, Cleo) digabung menjadi 1 item: "Air Mineral".
     * 2. "Paku Packing" diubah menjadi "Paku".
     * Berjalan idempoten dan aman jika sudah terselaraskan.
     */
    public static function selaraskanNamaStokResmi(bool $paksa = false): void
    {
        if (self::$stokResmiSudahDiselaraskan && ! $paksa) {
            return;
        }
        self::$stokResmiSudahDiselaraskan = true;

        try {
            if (! Schema::hasTable('data_stoks')) {
                return;
            }

            $semua = self::orderBy('urutan')->orderBy('id')->get();
            if ($semua->isEmpty()) {
                return;
            }

            // 1. Gabungkan Aqua & Cleo menjadi 1 item: "Air Mineral"
            $barisAir = $semua->filter(function (self $item) {
                $nm = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $item->nama_barang)), 'UTF-8');

                return in_array($nm, ['aqua', 'cleo', 'galon aqua', 'galon cleo', 'air mineral'], true)
                    || str_contains($nm, 'galon aqua')
                    || str_contains($nm, 'galon cleo')
                    || $nm === 'air mineral galon';
            })->values();

            $adaAquaAtauCleo = $barisAir->contains(function (self $item) {
                $nm = mb_strtolower(trim((string) $item->nama_barang), 'UTF-8');

                return str_contains($nm, 'aqua') || str_contains($nm, 'cleo');
            });

            if ($adaAquaAtauCleo && $barisAir->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::transaction(function () use ($barisAir) {
                    $utama = $barisAir->first(fn (self $r) => strcasecmp(trim((string) $r->nama_barang), 'Air Mineral') === 0)
                        ?? $barisAir->first();
                    $lainnya = $barisAir->filter(fn (self $r) => (int) $r->id !== (int) $utama->id)->values();

                    $totalJumlah = (int) $barisAir->sum(fn (self $r) => max(0, (int) $r->jumlah));
                    $hargaTerpilih = (float) ($utama->harga ?? 0);
                    $fotoTerpilih = $utama->foto_barang;
                    $satuanTerpilih = trim((string) ($utama->satuan ?? '')) ?: 'Buah';

                    foreach ($lainnya as $dup) {
                        if ($hargaTerpilih <= 0 && (float) ($dup->harga ?? 0) > 0) {
                            $hargaTerpilih = (float) $dup->harga;
                        }
                        if (empty($fotoTerpilih) && ! empty($dup->foto_barang)) {
                            $fotoTerpilih = $dup->foto_barang;
                        }
                        if (($satuanTerpilih === '' || $satuanTerpilih === '-') && ! empty($dup->satuan)) {
                            $satuanTerpilih = (string) $dup->satuan;
                        }
                    }

                    $dupIds = $lainnya->pluck('id')->map(fn ($id) => (int) $id)->all();
                    if (! empty($dupIds)) {
                        if (Schema::hasTable('pengajuan_asets') && Schema::hasColumn('pengajuan_asets', 'data_stok_id')) {
                            \Illuminate\Support\Facades\DB::table('pengajuan_asets')
                                ->whereIn('data_stok_id', $dupIds)
                                ->update(['data_stok_id' => $utama->id]);
                        }
                        self::whereIn('id', $dupIds)->delete();
                    }

                    $updateUtama = [
                        'nama_barang' => 'Air Mineral',
                        'jumlah' => $totalJumlah,
                        'satuan' => $satuanTerpilih,
                        'foto_barang' => $fotoTerpilih,
                    ];
                    if (self::punyaKolomHarga()) {
                        $updateUtama['harga'] = $hargaTerpilih;
                    }
                    $utama->update($updateUtama);
                });
            }

            // 2. Ubah "Paku Packing" menjadi "Paku" (gabung aman jika "Paku" sudah ada)
            $barisPakuPacking = self::whereRaw("LOWER(TRIM(nama_barang)) = 'paku packing'")->orderBy('id')->get();
            if ($barisPakuPacking->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::transaction(function () use ($barisPakuPacking) {
                    $existingPaku = self::whereRaw("LOWER(TRIM(nama_barang)) = 'paku'")->orderBy('id')->first();

                    if ($existingPaku) {
                        $tambahan = (int) $barisPakuPacking->sum(fn (self $r) => max(0, (int) $r->jumlah));
                        $dupIds = $barisPakuPacking->pluck('id')->map(fn ($id) => (int) $id)->all();

                        if (Schema::hasTable('pengajuan_asets') && Schema::hasColumn('pengajuan_asets', 'data_stok_id')) {
                            \Illuminate\Support\Facades\DB::table('pengajuan_asets')
                                ->whereIn('data_stok_id', $dupIds)
                                ->update(['data_stok_id' => $existingPaku->id]);
                        }

                        $updatePaku = ['jumlah' => max(0, (int) $existingPaku->jumlah) + $tambahan];
                        if (empty($existingPaku->foto_barang)) {
                            $fotoAlt = $barisPakuPacking->first(fn (self $r) => ! empty($r->foto_barang))?->foto_barang;
                            if ($fotoAlt) {
                                $updatePaku['foto_barang'] = $fotoAlt;
                            }
                        }
                        if (self::punyaKolomHarga() && (float) ($existingPaku->harga ?? 0) <= 0) {
                            $hargaAlt = (float) ($barisPakuPacking->first(fn (self $r) => (float) ($r->harga ?? 0) > 0)?->harga ?? 0);
                            if ($hargaAlt > 0) {
                                $updatePaku['harga'] = $hargaAlt;
                            }
                        }
                        $existingPaku->update($updatePaku);
                        self::whereIn('id', $dupIds)->delete();
                    } else {
                        $utamaPaku = $barisPakuPacking->first();
                        $lainnyaPaku = $barisPakuPacking->slice(1);
                        $totalPaku = (int) $barisPakuPacking->sum(fn (self $r) => max(0, (int) $r->jumlah));
                        $dupIds = $lainnyaPaku->pluck('id')->map(fn ($id) => (int) $id)->all();

                        if (! empty($dupIds)) {
                            if (Schema::hasTable('pengajuan_asets') && Schema::hasColumn('pengajuan_asets', 'data_stok_id')) {
                                \Illuminate\Support\Facades\DB::table('pengajuan_asets')
                                    ->whereIn('data_stok_id', $dupIds)
                                    ->update(['data_stok_id' => $utamaPaku->id]);
                            }
                            self::whereIn('id', $dupIds)->delete();
                        }

                        $utamaPaku->update([
                            'nama_barang' => 'Paku',
                            'jumlah' => $totalPaku,
                        ]);
                    }
                });
            }
        } catch (\Throwable $e) {
        }
    }
}
