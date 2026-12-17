<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Cabang extends Model
{
    public const NAMA_HEAD_OFFICE = 'Head Office';

    protected $table = 'cabangs';

    protected $fillable = ['nama_cabang'];

    private static bool $headOfficeSudahDiselaraskan = false;

    public function asets()
    {
        return $this->hasMany(DetailAset::class, 'cabang_id');
    }

    /**
     * Cek apakah nama lokasi/cabang merujuk pada Head Office (kantor pusat / HO).
     */
    public static function apakahHeadOffice(?string $nama): bool
    {
        $norm = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $nama)));
        if ($norm === '') {
            return false;
        }

        return in_array($norm, [
            'ho',
            'h.o',
            'h.o.',
            'head office',
            'headoffice',
            'head-office',
            'kantor pusat',
            'ho (head office)',
            'head office (ho)',
            'kantor pusat (head office)',
            'head office (kantor pusat)',
        ], true);
    }

    /**
     * Normalisasi label HO/Head Office menjadi "Head Office".
     */
    public static function normalisasiNama(?string $nama): string
    {
        $bersih = trim((string) preg_replace('/\s+/', ' ', (string) $nama));
        if (self::apakahHeadOffice($bersih)) {
            return self::NAMA_HEAD_OFFICE;
        }

        return $bersih;
    }

    /**
     * Pastikan data cabang "HO" di database sudah diubah menjadi "Head Office" secara idempoten.
     * Jika keduanya ada ("HO" dan "Head Office"), seluruh relasi digabung aman ke "Head Office".
     */
    public static function pastikanHeadOfficeSelaras(bool $paksa = false): void
    {
        if (self::$headOfficeSudahDiselaraskan && ! $paksa) {
            return;
        }
        self::$headOfficeSudahDiselaraskan = true;

        try {
            if (! Schema::hasTable('cabangs')) {
                return;
            }

            $semua = self::orderBy('id')->get();
            $barisHo = $semua->filter(fn (self $c) => self::apakahHeadOffice($c->nama_cabang))->values();

            if ($barisHo->isEmpty()) {
                return;
            }

            // Pilih baris yang sudah bernama "Head Office", atau baris pertama yang cocok
            $utama = $barisHo->first(fn (self $c) => strcasecmp(trim((string) $c->nama_cabang), self::NAMA_HEAD_OFFICE) === 0)
                ?? $barisHo->first();

            $perluRename = trim((string) $utama->nama_cabang) !== self::NAMA_HEAD_OFFICE;
            $duplikat = $barisHo->filter(fn (self $c) => (int) $c->id !== (int) $utama->id)->values();

            if (! $perluRename && $duplikat->isEmpty()) {
                return;
            }

            DB::transaction(function () use ($utama, $perluRename, $duplikat) {
                $duplikatIds = $duplikat->pluck('id')->map(fn ($id) => (int) $id)->all();

                if (! empty($duplikatIds)) {
                    if (Schema::hasTable('detail_aset') && Schema::hasColumn('detail_aset', 'cabang_id')) {
                        DB::table('detail_aset')->whereIn('cabang_id', $duplikatIds)->update(['cabang_id' => $utama->id]);
                    }
                    if (Schema::hasTable('users') && Schema::hasColumn('users', 'cabang_id')) {
                        DB::table('users')->whereIn('cabang_id', $duplikatIds)->update(['cabang_id' => $utama->id]);
                    }
                    if (Schema::hasTable('pengajuan_asets') && Schema::hasColumn('pengajuan_asets', 'cabang_tujuan_id')) {
                        DB::table('pengajuan_asets')->whereIn('cabang_tujuan_id', $duplikatIds)->update(['cabang_tujuan_id' => $utama->id]);
                    }
                    if (Schema::hasTable('pembayaran_sewa_bangunans') && Schema::hasColumn('pembayaran_sewa_bangunans', 'cabang_id')) {
                        DB::table('pembayaran_sewa_bangunans')->whereIn('cabang_id', $duplikatIds)->update(['cabang_id' => $utama->id]);
                    }
                    self::whereIn('id', $duplikatIds)->delete();
                }

                if ($perluRename) {
                    $utama->nama_cabang = self::NAMA_HEAD_OFFICE;
                    $utama->save();
                }

                // Selaraskan teks lokasi_saat_ini & cabang pengajuan lama dari "HO" -> "Head Office"
                if (Schema::hasTable('detail_aset') && Schema::hasColumn('detail_aset', 'lokasi_saat_ini')) {
                    DB::table('detail_aset')
                        ->whereRaw("LOWER(TRIM(lokasi_saat_ini)) IN ('ho', 'h.o', 'h.o.', 'headoffice', 'ho (head office)')")
                        ->update(['lokasi_saat_ini' => self::NAMA_HEAD_OFFICE]);
                }
                if (Schema::hasTable('pengajuan_asets')) {
                    if (Schema::hasColumn('pengajuan_asets', 'cabang_asal')) {
                        DB::table('pengajuan_asets')
                            ->whereRaw("LOWER(TRIM(cabang_asal)) IN ('ho', 'h.o', 'h.o.', 'headoffice', 'ho (head office)')")
                            ->update(['cabang_asal' => self::NAMA_HEAD_OFFICE]);
                    }
                    if (Schema::hasColumn('pengajuan_asets', 'cabang_tujuan')) {
                        DB::table('pengajuan_asets')
                            ->whereRaw("LOWER(TRIM(cabang_tujuan)) IN ('ho', 'h.o', 'h.o.', 'headoffice', 'ho (head office)')")
                            ->update(['cabang_tujuan' => self::NAMA_HEAD_OFFICE]);
                    }
                }
            });
        } catch (\Throwable $e) {
        }
    }

    /**
     * Pisahkan entri Head Office (berdiri sendiri) dari daftar Cabang reguler.
     *
     * @return array{head_office: ?Cabang, cabangs: Collection<int, Cabang>}
     */
    public static function pisahkanHeadOfficeDanCabang(iterable $daftarCabang): array
    {
        $koleksi = collect($daftarCabang);
        $headOffice = $koleksi->first(fn ($c) => self::apakahHeadOffice($c->nama_cabang ?? null));
        $cabangReguler = $koleksi
            ->reject(fn ($c) => self::apakahHeadOffice($c->nama_cabang ?? null))
            ->values();

        return [
            'head_office' => $headOffice,
            'cabangs' => $cabangReguler,
        ];
    }
}
