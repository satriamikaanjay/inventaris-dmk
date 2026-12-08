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

    /**
     * Pemetaan otoritatif Nama Aset -> Kunci KATEGORI_MURNI sesuai FORM_INVENTARIS_DMK_REVISI_1.xlsx.
     */
    public const PETA_NAMA_ASET_MURNI = [
        // A - Tanah dan Bangunan
        'tanah' => 'A',
        'bangunan' => 'A',

        // B - Furniture
        'banner' => 'B',
        'standing banner' => 'B',
        'standinng banner' => 'B',
        'brangkas' => 'B',
        'cermin' => 'B',
        'estalase kaca' => 'B',
        'etalase kaca' => 'B',
        'guci minum' => 'B',
        'kursi bulat besi' => 'B',
        'kursi jaring statis' => 'B',
        'kursi kayu' => 'B',
        'kursi kerja' => 'B',
        'kursi kerja putar' => 'B',
        'kursi kerja statis' => 'B',
        'kursi kondangan' => 'B',
        'kursi pendek putar' => 'B',
        'kursi penjalin' => 'B',
        'kursi plastik' => 'B',
        'kursi siswa' => 'B',
        'kursi sofa 1 seater' => 'B',
        'kursi sofa panjang' => 'B',
        'kursi statis' => 'B',
        'kursi tunggu' => 'B',
        'laci' => 'B',
        'lemari besi' => 'B',
        'lemari brankas' => 'B',
        'lemari bufet tv' => 'B',
        'lemari dokumen' => 'B',
        'lemari kayu' => 'B',
        'lemari rak' => 'B',
        'loker' => 'B',
        'meja biru' => 'B',
        'meja bod' => 'B',
        'meja bulat besi pendek' => 'B',
        'meja bulat kayu' => 'B',
        'meja bundar' => 'B',
        'meja counter' => 'B',
        'meja dapur' => 'B',
        'meja kasir' => 'B',
        'meja kecil' => 'B',
        'meja kerja' => 'B',
        'meja kerja kecil' => 'B',
        'meja makan' => 'B',
        'meja mimbar' => 'B',
        'meja plastik' => 'B',
        'meja rapat' => 'B',
        'meja segi tiga' => 'B',
        'meja susun' => 'B',
        'meja tamu' => 'B',
        'miniatur pesawat' => 'B',
        'papan tulis' => 'B',
        'pengharum ruangan' => 'B',
        'rak besi' => 'B',
        'rak kayu' => 'B',
        'rak meja' => 'B',
        'rak sortir dokumen' => 'B',
        'spon tidur' => 'B',
        'tong sampah besar' => 'B',
        'tong sampah kecil' => 'B',

        // C - Elektronik
        'ac' => 'C',
        'aki charge' => 'C',
        'antena' => 'C',
        'baterai server' => 'C',
        'briket tv' => 'C',
        'bracket tv' => 'C',
        'cctv' => 'C',
        'cpu' => 'C',
        'dinamo air' => 'C',
        'dispenser' => 'C',
        'dvd' => 'C',
        'fingerprint' => 'C',
        'hp' => 'C',
        'jam dinding' => 'C',
        'kabel monitor' => 'C',
        'kalkulator' => 'C',
        'kasir' => 'C',
        'keyboard' => 'C',
        'kipas angin' => 'C',
        'kulkas' => 'C',
        'kulkas kamera' => 'C',
        'laptop' => 'C',
        'mesin fax' => 'C',
        'monitor' => 'C',
        'mouse' => 'C',
        'pompa air' => 'C',
        'print label' => 'C',
        'printer' => 'C',
        'printer barcode' => 'C',
        'printer nota' => 'C',
        'printer termal' => 'C',
        'proyektor' => 'C',
        'router' => 'C',
        'speaker' => 'C',
        'telepon seluler' => 'C',
        'timbangan' => 'C',
        'tv' => 'C',
        'usb adaptor' => 'C',

        // D - Kendaraan Operasional
        'mobil' => 'D',
        'mobil box' => 'D',
        'motor' => 'D',
        'truck' => 'D',
        'truk' => 'D',

        // F - Alat Logistik
        'apar' => 'F',
        'box besar' => 'F',
        'hand pallet' => 'F',
        'keranjang paket besar' => 'F',
        'key bca' => 'F',
        'palet kayu' => 'F',
        'pallet kayu' => 'F',
        'palet plastik' => 'F',
        'pallet plastik' => 'F',
        'trolly' => 'F',
        'troli' => 'F',
        'tangga' => 'F',
        'sapu' => 'F',
        'alat pel' => 'F',
        'gelas' => 'F',
        'piring' => 'F',
        'cangkir' => 'F',
        'stoples' => 'F',
        'kompor gas' => 'F',
        'cikrak' => 'F',
        'kaleng' => 'F',
        'kain pel' => 'F',
        'kemoceng' => 'F',
        'hanger' => 'F',
        'tabung' => 'F',
        'pisau' => 'F',
        'gergaji' => 'F',
        'kotak pensil' => 'F',
        'stampel dmk' => 'F',
        'meteran' => 'F',
        'tape cutter' => 'F',
        'tepak atk' => 'F',
        'box file' => 'F',
    ];

    protected $table = 'kategoris';

    protected $fillable = [
        'nama_kategori',
        'kode_kategori',
    ];

    /**
     * Mengembalikan nama kategori murni berdasarkan nama aset standar file terbaru (jika terdaftar).
     */
    public static function namaKategoriMurniDariNamaAset(?string $namaAset): ?string
    {
        $norm = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $namaAset)), 'UTF-8');
        if ($norm === '' || ! isset(self::PETA_NAMA_ASET_MURNI[$norm])) {
            return null;
        }

        $kunci = self::PETA_NAMA_ASET_MURNI[$norm];

        return self::KATEGORI_MURNI[$kunci] ?? null;
    }

    /**
     * Menentukan kode dan nama kategori murni (5 kategori sesuai file inventaris terbaru).
     * Memprioritaskan teks kolom Kategori pada file baru, lalu nama aset standar, lalu huruf depan Kode Aset.
     *
     * @return array{kode: string, nama: string}
     */
    public static function resolusiKategoriMurni(?string $namaKategoriMentah, ?string $hurufKode = null, ?string $namaAset = null): array
    {
        $bersih = trim((string) preg_replace('/\s+/', ' ', (string) $namaKategoriMentah));
        if ($bersih !== '' && ! str_starts_with($bersih, '=') && ! str_starts_with($bersih, '#')) {
            $lower = mb_strtolower($bersih, 'UTF-8');
            if (isset(self::ALIAS_NAMA_KE_KODE[$lower])) {
                $kode = self::ALIAS_NAMA_KE_KODE[$lower];

                return ['kode' => $kode, 'nama' => self::KATEGORI_MURNI[$kode]];
            }
        }

        $namaDariAset = self::namaKategoriMurniDariNamaAset($namaAset);
        if ($namaDariAset !== null) {
            $lowerKat = mb_strtolower($namaDariAset, 'UTF-8');
            $kode = self::ALIAS_NAMA_KE_KODE[$lowerKat] ?? 'B';

            return ['kode' => $kode, 'nama' => $namaDariAset];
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

    public static function ambilAtauBuatKategoriMurni(?string $namaKategoriMentah, ?string $hurufKode = null, ?string $namaAset = null): self
    {
        $target = self::resolusiKategoriMurni($namaKategoriMentah, $hurufKode, $namaAset);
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

            // Jika kode default (misal F atau E) sudah dipakai kategori lain, cari kode huruf bebas
            foreach (['F', 'E', 'G', 'H'] as $kandidatHuruf) {
                $terpakai = static::query()->whereRaw('UPPER(TRIM(kode_kategori)) = ?', [$kandidatHuruf])->exists();
                if (! $terpakai) {
                    return static::create([
                        'kode_kategori' => $kandidatHuruf,
                        'nama_kategori' => $namaTarget,
                    ]);
                }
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
     * Memperbarui awalan kode_aset pada detail_aset ketika kode_kategori berubah (contoh: F.04/... -> E.04/...).
     */
    public static function sinkronkanAwalanKodeAset(int $kategoriId, string $kodeBaruMentah, ?string $kodeLamaMentah = null): int
    {
        if (! Schema::hasTable('detail_aset')) {
            return 0;
        }

        $kodeBaru = strtoupper(trim($kodeBaruMentah));
        if ($kodeBaru === '') {
            return 0;
        }

        $kodeLama = $kodeLamaMentah !== null ? strtoupper(trim($kodeLamaMentah)) : null;
        $baris = DB::table('detail_aset')
            ->where('kategori_id', $kategoriId)
            ->get(['aset_id', 'kode_aset']);

        $diperbarui = 0;
        foreach ($baris as $row) {
            $kodeSekarang = trim((string) ($row->kode_aset ?? ''));
            if ($kodeSekarang === '' || $kodeSekarang === '-') {
                continue;
            }

            $kodeHasil = null;
            if (preg_match('/^([A-Za-z0-9_-]+)\.(\d+.*)$/', $kodeSekarang, $m)) {
                if (strtoupper($m[1]) !== $kodeBaru) {
                    $kodeHasil = $kodeBaru.'.'.$m[2];
                }
            } elseif ($kodeLama !== null && $kodeLama !== '' && $kodeLama !== $kodeBaru) {
                if (preg_match('/^'.preg_quote($kodeLama, '/').'([-\/].+)$/i', $kodeSekarang, $m2)) {
                    $kodeHasil = $kodeBaru.$m2[1];
                }
            }

            if ($kodeHasil !== null && $kodeHasil !== $kodeSekarang) {
                DB::table('detail_aset')
                    ->where('aset_id', $row->aset_id)
                    ->update(['kode_aset' => $kodeHasil]);
                $diperbarui++;
            }
        }

        return $diperbarui;
    }

    /**
     * Memindahkan aset & item dari kategori lama ke 5 kategori murni terbaru, menyelaraskan kategori
     * tiap item/detail_aset sesuai file terbaru, serta menyelaraskan awalan kode_aset dengan kode_kategori aktif.
     */
    public static function selaraskanKategoriMurni(bool $paksaPetaFileBaru = false): void
    {
        if (! Schema::hasTable('kategoris')) {
            return;
        }

        $semua = static::query()->orderBy('id')->get();
        if ($semua->isEmpty()) {
            return;
        }

        $adaPerubahanDetail = false;
        $punyaKolomKategoriTeks = Schema::hasTable('detail_aset') && Schema::hasColumn('detail_aset', 'kategori');

        DB::transaction(function () use ($semua, &$adaPerubahanDetail, $paksaPetaFileBaru, $punyaKolomKategoriTeks) {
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
                            $payloadMove = ['kategori_id' => $target->id];
                            if ($punyaKolomKategoriTeks) {
                                $payloadMove['kategori'] = $target->nama_kategori;
                            }
                            $moved = DB::table('detail_aset')
                                ->where('kategori_id', $kat->id)
                                ->update($payloadMove);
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
                                    $payloadMove = ['kategori_id' => $utama->id];
                                    if ($punyaKolomKategoriTeks) {
                                        $payloadMove['kategori'] = $utama->nama_kategori;
                                    }
                                    $moved = DB::table('detail_aset')
                                        ->where('kategori_id', $kat->id)
                                        ->update($payloadMove);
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

            // 1. Pastikan seluruh item standar pada file inventaris terbaru berada di kategori murni yang benar
            if (Schema::hasTable('items')) {
                $petaKategoriKanonik = [];
                foreach (static::query()->orderBy('id')->get() as $kRow) {
                    $petaKategoriKanonik[mb_strtolower(trim((string) $kRow->nama_kategori), 'UTF-8')] = $kRow;
                }

                $daftarItem = DB::table('items')->get(['id', 'nama_aset', 'kategori_id']);
                foreach ($daftarItem as $it) {
                    $namaKatResmi = self::namaKategoriMurniDariNamaAset((string) ($it->nama_aset ?? ''));
                    if ($namaKatResmi === null) {
                        continue;
                    }
                    $lowerResmi = mb_strtolower($namaKatResmi, 'UTF-8');
                    $katTarget = $petaKategoriKanonik[$lowerResmi] ?? null;
                    if (! $katTarget && ($paksaPetaFileBaru || ! empty($petaKategoriKanonik))) {
                        $kodeDef = self::ALIAS_NAMA_KE_KODE[$lowerResmi] ?? 'B';
                        $katTarget = self::ambilAtauBuatKategoriMurni($namaKatResmi, $kodeDef);
                        $petaKategoriKanonik[$lowerResmi] = $katTarget;
                    }
                    if ($katTarget && (int) $it->kategori_id !== (int) $katTarget->id) {
                        DB::table('items')
                            ->where('id', $it->id)
                            ->update(['kategori_id' => $katTarget->id]);
                    }
                }
            }

            // 2. Pastikan detail_aset.kategori_id selalu sinkron dengan items.kategori_id (contoh: seluruh AC masuk Elektronik)
            if (Schema::hasTable('detail_aset') && Schema::hasTable('items')) {
                $petaNamaKatById = static::query()->pluck('nama_kategori', 'id')->all();
                $mismatched = DB::table('detail_aset as da')
                    ->join('items as it', 'da.item_id', '=', 'it.id')
                    ->whereNotNull('it.kategori_id')
                    ->where(function ($q) {
                        $q->whereNull('da.kategori_id')
                            ->orWhereColumn('da.kategori_id', '!=', 'it.kategori_id');
                    })
                    ->get(['da.aset_id', 'it.kategori_id as target_kategori_id']);

                foreach ($mismatched as $mRow) {
                    $targetKatId = (int) $mRow->target_kategori_id;
                    $payloadSync = ['kategori_id' => $targetKatId];
                    if ($punyaKolomKategoriTeks && isset($petaNamaKatById[$targetKatId])) {
                        $payloadSync['kategori'] = $petaNamaKatById[$targetKatId];
                    }
                    DB::table('detail_aset')
                        ->where('aset_id', $mRow->aset_id)
                        ->update($payloadSync);
                    $adaPerubahanDetail = true;
                }
            }

            // 3. Pastikan awalan kode_aset (misal F.04/...) selalu mengikuti kode_kategori terkini (misal Alat Logistik = E -> E.04/...)
            if (Schema::hasTable('detail_aset')) {
                foreach (static::query()->get(['id', 'kode_kategori', 'nama_kategori']) as $katAktif) {
                    $kodeAktif = strtoupper(trim((string) ($katAktif->kode_kategori ?? '')));
                    if ($kodeAktif !== '') {
                        $changedPrefix = self::sinkronkanAwalanKodeAset((int) $katAktif->id, $kodeAktif);
                        if ($changedPrefix > 0) {
                            $adaPerubahanDetail = true;
                        }
                    }
                    if ($punyaKolomKategoriTeks) {
                        DB::table('detail_aset')
                            ->where('kategori_id', $katAktif->id)
                            ->where(function ($q) use ($katAktif) {
                                $q->whereNull('kategori')
                                    ->orWhere('kategori', '!=', $katAktif->nama_kategori);
                            })
                            ->update(['kategori' => $katAktif->nama_kategori]);
                    }
                }
            }
        });

        if (class_exists(DetailAset::class) && Schema::hasTable('detail_aset')) {
            if (method_exists(DetailAset::class, 'selaraskanTipeBerjalanDatabase')) {
                DetailAset::selaraskanTipeBerjalanDatabase();
            }
            if ($adaPerubahanDetail) {
                DetailAset::sinkronkanSemuaUnit();
            }
        }
    }
}
