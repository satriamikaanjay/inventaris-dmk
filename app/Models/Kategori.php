<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Kategori extends Model
{
    use HasFactory;

    public const KATEGORI_MURNI = [
        'A' => 'Tanah dan Bangunan',
        'B' => 'Furniture',
        'C' => 'Elektronik',
        'D' => 'Kendaraan Operasional',
        'F' => 'Alat Logistik',
    ];

    private const ALIAS_NAMA_KE_KODE = [
        'tanah dan bangunan' => 'A',
        'tanah & bangunan' => 'A',
        'tanah/bangunan' => 'A',
        'furniture' => 'B',
        'mebeulair' => 'B',
        'mebel' => 'B',
        'dekorasi' => 'B',
        'elektronik' => 'C',
        'kendaraan operasional' => 'D',
        'kendaraan operasinal' => 'D',
        'kendraan operasional' => 'D',
        'mekanik' => 'D',
        'alat logistik' => 'F',
        'logistik' => 'F',
        'alat rumah tangga' => 'F',
        'alat rt' => 'F',
        'alat kantor' => 'F',
    ];

    private const ALIAS_HURUF_KE_KODE = [
        'A' => 'A',
        'B' => 'B',
        'C' => 'C',
        'D' => 'D',
        'E' => 'F',
        'F' => 'F',
        'G' => 'B',
        'H' => 'F',
    ];

    private const KATEGORI_DIHAPUS_KE_KODE = [
        'alat rumah tangga' => 'F',
        'alat rt' => 'F',
        'alat kantor' => 'F',
        'dekorasi' => 'B',
        'mebeulair' => 'B',
        'kendaraan operasinal' => 'D',
        'kendraan operasional' => 'D',
        'mekanik' => 'D',
        'tanah & bangunan' => 'A',
        'tanah/bangunan' => 'A',
    ];

    protected $table = 'kategoris';

    protected $fillable = [
        'nama_kategori',
        'kode_kategori',
    ];

    /**
     * Menentukan kode dan nama kategori murni (5 kategori sesuai file inventaris terbaru).
     * Memprioritaskan teks kolom Kategori pada file baru, lalu fallback ke huruf depan Kode Aset.
     *
     * @return array{kode: string, nama: string}
     */
    public static function resolusiKategoriMurni(?string $namaKategoriMentah, ?string $hurufKode = null): array
    {
        $bersih = trim((string) preg_replace('/\s+/', ' ', (string) $namaKategoriMentah));
        if ($bersih !== '' && ! str_starts_with($bersih, '=') && ! str_starts_with($bersih, '#')) {
            $lower = mb_strtolower($bersih, 'UTF-8');
            if (isset(self::ALIAS_NAMA_KE_KODE[$lower])) {
                $kode = self::ALIAS_NAMA_KE_KODE[$lower];

                return ['kode' => $kode, 'nama' => self::KATEGORI_MURNI[$kode]];
            }
        }

        $huruf = strtoupper(trim((string) $hurufKode));
        if ($huruf !== '' && isset(self::ALIAS_HURUF_KE_KODE[$huruf])) {
            $kode = self::ALIAS_HURUF_KE_KODE[$huruf];

            return ['kode' => $kode, 'nama' => self::KATEGORI_MURNI[$kode]];
        }

        if ($bersih !== '' && ! str_starts_with($bersih, '=') && ! str_starts_with($bersih, '#')) {
            return [
                'kode' => $huruf !== '' ? $huruf : 'B',
                'nama' => mb_convert_case($bersih, MB_CASE_TITLE, 'UTF-8'),
            ];
        }

        return ['kode' => 'B', 'nama' => self::KATEGORI_MURNI['B']];
    }

    public static function ambilAtauBuatKategoriMurni(?string $namaKategoriMentah, ?string $hurufKode = null): self
    {
        $target = self::resolusiKategoriMurni($namaKategoriMentah, $hurufKode);
        $kodeTarget = $target['kode'];
        $namaTarget = $target['nama'];
        $namaLower = mb_strtolower($namaTarget, 'UTF-8');

        $existingByName = static::query()
            ->whereRaw('LOWER(TRIM(nama_kategori)) = ?', [$namaLower])
            ->orderBy('id')
            ->first();

        if ($existingByName) {
            return $existingByName;
        }

        $existingByCode = static::query()
            ->whereRaw('UPPER(TRIM(kode_kategori)) = ?', [$kodeTarget])
            ->orderBy('id')
            ->first();

        if ($existingByCode) {
            $existingLower = mb_strtolower(trim((string) $existingByCode->nama_kategori), 'UTF-8');
            if ($existingLower === $namaLower || isset(self::ALIAS_NAMA_KE_KODE[$existingLower])) {
                if ($existingByCode->nama_kategori !== $namaTarget) {
                    $existingByCode->update(['nama_kategori' => $namaTarget]);
                }

                return $existingByCode;
            }

            $kodeUnik = $kodeTarget.'-'.substr(strtoupper(preg_replace('/[^A-Za-z]/', '', $namaTarget)), 0, 3);

            return static::firstOrCreate(
                ['kode_kategori' => $kodeUnik],
                ['nama_kategori' => $namaTarget]
            );
        }

        return static::create([
            'kode_kategori' => $kodeTarget,
            'nama_kategori' => $namaTarget,
        ]);
    }

    /**
     * Memindahkan aset & item dari kategori lama (Alat Rumah Tangga, Dekorasi, Alat Kantor, typo)
     * ke 5 kategori murni terbaru lalu menghapus kategori lama tersebut.
     */
    public static function selaraskanKategoriMurni(): void
    {
        if (! Schema::hasTable('kategoris')) {
            return;
        }

        $semua = static::query()->orderBy('id')->get();
        if ($semua->isEmpty()) {
            return;
        }

        $adaPerubahanDetail = false;

        DB::transaction(function () use ($semua, &$adaPerubahanDetail) {
            $kanonikTerlihat = [];

            foreach ($semua as $kat) {
                $namaTrim = trim((string) preg_replace('/\s+/', ' ', (string) $kat->nama_kategori));
                $lower = mb_strtolower($namaTrim, 'UTF-8');

                if (isset(self::KATEGORI_DIHAPUS_KE_KODE[$lower])) {
                    $kodeTujuan = self::KATEGORI_DIHAPUS_KE_KODE[$lower];
                    $namaTujuan = self::KATEGORI_MURNI[$kodeTujuan];
                    $target = self::ambilAtauBuatKategoriMurni($namaTujuan, $kodeTujuan);

                    if ((int) $target->id !== (int) $kat->id) {
                        if (Schema::hasTable('detail_aset')) {
                            $moved = DB::table('detail_aset')
                                ->where('kategori_id', $kat->id)
                                ->update(['kategori_id' => $target->id]);
                            if ($moved > 0) {
                                $adaPerubahanDetail = true;
                            }
                        }
                        if (Schema::hasTable('items')) {
                            DB::table('items')
                                ->where('kategori_id', $kat->id)
                                ->update(['kategori_id' => $target->id]);
                        }
                        $kat->delete();
                    }

                    continue;
                }

                // Rapikan duplikat penulisan huruf besar/kecil pada 5 kategori murni
                foreach (self::KATEGORI_MURNI as $kodeResmi => $namaResmi) {
                    if ($lower === mb_strtolower($namaResmi, 'UTF-8')) {
                        if (isset($kanonikTerlihat[$kodeResmi])) {
                            $utama = $kanonikTerlihat[$kodeResmi];
                            if ((int) $utama->id !== (int) $kat->id) {
                                if (Schema::hasTable('detail_aset')) {
                                    $moved = DB::table('detail_aset')
                                        ->where('kategori_id', $kat->id)
                                        ->update(['kategori_id' => $utama->id]);
                                    if ($moved > 0) {
                                        $adaPerubahanDetail = true;
                                    }
                                }
                                if (Schema::hasTable('items')) {
                                    DB::table('items')
                                        ->where('kategori_id', $kat->id)
                                        ->update(['kategori_id' => $utama->id]);
                                }
                                $kat->delete();
                            }
                        } else {
                            if ($kat->nama_kategori !== $namaResmi) {
                                $kat->update(['nama_kategori' => $namaResmi]);
                            }
                            $kanonikTerlihat[$kodeResmi] = $kat;
                        }
                        break;
                    }
                }
            }
        });

        if ($adaPerubahanDetail && class_exists(DetailAset::class) && Schema::hasTable('detail_aset')) {
            DetailAset::sinkronkanSemuaUnit();
        }
    }
}
