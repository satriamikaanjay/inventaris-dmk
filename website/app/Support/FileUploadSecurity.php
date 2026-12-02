<?php

namespace App\Support;

use App\Models\RiwayatAktivitas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class FileUploadSecurity
{
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'];

    public const MAX_FILE_BYTES = 10485760;

    /**
     * Deteksi segmen ekstensi berbahaya di posisi mana pun pada nama file
     * termasuk bypass menggunakan underscore (_), dash (-), titik ganda (.php.jpg),
     * semicolon (;), colon (:), spasi, atau null byte.
     */
    public const DANGEROUS_EXTENSIONS_REGEX = '/\.(?:php\d*|phtml|pht|pgif|phar|hphp|ctp|inc|module|pl|py|pyc|pyo|cgi|fcgi|sh|bash|zsh|ksh|bat|cmd|exe|dll|msi|msp|com|scr|pif|cpl|hta|htaccess|htpasswd|ini|user\.ini|config|conf|jsp|jspx|jsf|asp|aspx|asa|asax|ascx|ashx|asmx|axd|cer|cdx|shtml|shtm|stm|svg|svgz|html|htm|xhtml|xml|xsl|xslt|js|mjs|cjs|ts|vbs|vbe|wsf|wsh|ps1|psm1|psd1|reg|jar|war|ear|rb|erb|lua|tcl)(?:$|[.\-_\/\\\\;\s\x00:$])/i';

    /**
     * Ekstensi berbahaya di dalam arsip OOXML (.xlsx/.docx).
     * Mengecualikan .xml karena arsip Office modern wajib berisi file XML
     * seperti [Content_Types].xml, xl/workbook.xml, dan xl/worksheets/sheet1.xml.
     */
    private const OOXML_DANGEROUS_ENTRY_EXTENSIONS_REGEX = '/\.(?:php\d*|phtml|pht|pgif|phar|hphp|ctp|inc|module|pl|py|pyc|pyo|cgi|fcgi|sh|bash|zsh|ksh|bat|cmd|exe|dll|msi|msp|com|scr|pif|cpl|hta|htaccess|htpasswd|ini|user\.ini|config|conf|jsp|jspx|jsf|asp|aspx|asa|asax|ascx|ashx|asmx|axd|cer|cdx|shtml|shtm|stm|svg|svgz|html|htm|xhtml|xsl|xslt|js|mjs|cjs|ts|vbs|vbe|wsf|wsh|ps1|psm1|psd1|reg|jar|war|ear|rb|erb|lua|tcl)(?:$|[.\-_\/\\\\;\s\x00:$])/i';

    private const ALLOWED_MIMES_BY_EXTENSION = [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png', 'image/x-png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'bmp'  => ['image/bmp', 'image/x-ms-bmp', 'image/x-bmp'],
        'pdf'  => ['application/pdf', 'application/x-pdf'],
        'doc'  => ['application/msword', 'application/cdfv2', 'application/vnd.ms-word', 'application/vnd.ms-office', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed'],
        'xls'  => ['application/vnd.ms-excel', 'application/cdfv2', 'application/msexcel', 'application/vnd.ms-office', 'application/x-ole-storage'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed'],
        'csv'  => [
            'text/csv',
            'text/plain',
            'application/csv',
            'text/x-csv',
            'application/x-csv',
            'application/vnd.ms-excel',
        ],
    ];

    public static function validateUploadedFile(
        ?UploadedFile $file,
        array $allowedExtensions = self::ALLOWED_EXTENSIONS,
        int $maxBytes = self::MAX_FILE_BYTES
    ): ?string {
        if (!$file || !$file->isValid()) {
            return 'File lampiran gagal diunggah atau rusak.';
        }

        $origName = (string) $file->getClientOriginalName();
        $ext = strtolower(trim((string) $file->getClientOriginalExtension()));
        $realPath = $file->getRealPath();

        if (!$realPath || !is_file($realPath)) {
            return 'File lampiran tidak dapat diverifikasi di server.';
        }

        $size = (int) (@filesize($realPath) ?: $file->getSize() ?: 0);
        if ($size <= 0) {
            return 'File lampiran kosong atau tidak valid.';
        }
        if ($size > $maxBytes) {
            return 'Ukuran file "' . strip_tags($origName) . '" melebihi batas maksimal (' . (int) floor($maxBytes / 1048576) . ' MB).';
        }

        $realMime = self::detectMimeFromFile($realPath);
        $fullBytes = (string) @file_get_contents($realPath);
        if ($fullBytes === '') {
            return 'File lampiran kosong atau gagal dibaca di server.';
        }

        return self::validateMetadataAndBytes($origName, $ext, $realMime, $fullBytes, $allowedExtensions);
    }

    public static function validateRawUpload(
        string $originalName,
        string $bytes,
        array $allowedExtensions = self::ALLOWED_EXTENSIONS,
        int $maxBytes = self::MAX_FILE_BYTES
    ): ?string {
        $size = strlen($bytes);
        if ($size <= 0) {
            return 'File lampiran kosong atau format base64 tidak valid.';
        }
        if ($size > $maxBytes) {
            return 'Ukuran file "' . strip_tags($originalName) . '" melebihi batas maksimal (' . (int) floor($maxBytes / 1048576) . ' MB).';
        }

        $ext = strtolower(trim((string) pathinfo($originalName, PATHINFO_EXTENSION)));
        $realMime = self::detectMimeFromBytes($bytes);

        return self::validateMetadataAndBytes($originalName, $ext, $realMime, $bytes, $allowedExtensions);
    }

    public static function generateSafeFilename(string $extension): string
    {
        $cleanExt = preg_replace('/[^a-z0-9]/', '', strtolower(trim($extension))) ?: 'bin';
        $safeWhitelist = array_merge(self::ALLOWED_EXTENSIONS, ['csv']);

        if (!in_array($cleanExt, $safeWhitelist, true) || preg_match('/^(?:php\d*|pht.*|phar|inc|pl|py|sh|bat|cmd|exe|dll|jsp|asp.*|cgi|hta.*|svg.*|htm.*|js|vbs)$/i', $cleanExt)) {
            $cleanExt = 'bin';
        }

        return time() . '_' . bin2hex(random_bytes(8)) . '.' . $cleanExt;
    }

    public static function hasDangerousFilename(string $filename): bool
    {
        $trimmed = trim($filename);
        if ($trimmed === '' || str_contains($trimmed, "\0") || str_contains($trimmed, '..')) {
            return true;
        }

        if (preg_match('/[\/\\\\:*?"<>|;\x00-\x1f]/', basename($trimmed))) {
            return true;
        }

        if (preg_match('/[.\s]+$/', $trimmed)) {
            return true;
        }

        $base = basename($trimmed);
        if (preg_match(self::DANGEROUS_EXTENSIONS_REGEX, $base)) {
            return true;
        }

        // Cek juga jika karakter non-alfanumerik dihapus pada tiap segmen titik (mencegah ph-p, ph_p)
        $parts = explode('.', $base);
        if (count($parts) > 1) {
            foreach ($parts as $idx => $part) {
                if ($idx === 0) {
                    continue;
                }
                $normalizedPart = preg_replace('/[^a-z0-9]/i', '', strtolower($part));
                if ($normalizedPart !== '' && preg_match('/^(?:php\d*|phtml|pht|pgif|phar|hphp|ctp|inc|module|cgi|fcgi|pl|py|sh|bash|bat|cmd|exe|dll|msi|jsp|jspx|asp|aspx|asa|asax|cer|hta|htaccess|htpasswd|ini|userini|svg|svgz|html|htm|xhtml|shtml|js|mjs|vbs|vbe|wsf|wsh|ps1|scr|reg|com)$/i', $normalizedPart)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function containsMaliciousContent(string $bytes, bool $isOoxmlInternalXml = false): ?string
    {
        if ($bytes === '') {
            return null;
        }

        // Scan baik konten asli maupun konten dengan null-byte/UTF-16 padding dihapus
        $variants = [$bytes];
        if (str_contains($bytes, "\0")) {
            $variants[] = str_replace("\0", '', $bytes);
        }

        foreach ($variants as $content) {
            if (preg_match('/<\?php\b/i', $content) || preg_match('/<\?=(?=[\x09\x0A\x0D\x20-\x7E]{2,})/', $content)) {
                return 'Tag eksekusi PHP (<?php / <?=)';
            }
            if (preg_match('/<\s*script\b[^>]*>/i', $content)) {
                return 'Tag <script> berbahaya';
            }
            if (!$isOoxmlInternalXml && preg_match('/<\s*(?:svg|iframe|object|embed|applet|meta|link|base|form)(?:\s[^>]*)?>/i', $content)) {
                return 'Tag HTML/SVG aktif berbahaya';
            }
            if (preg_match('/__HALT_COMPILER\s*\(/i', $content)) {
                return 'PHAR compiler stub (__HALT_COMPILER)';
            }
            if (preg_match('/<%\s*(?:=|@|[a-zA-Z_])[\x09\x0A\x0D\x20-\x7E]{0,500}%>/', $content)) {
                return 'ASP/JSP script tag (<%)';
            }
            if (preg_match('/<\?(?!xml\b)[\x09\x0A\x0D\x20-\x7E]{0,300}?(?:\b(?:eval|system|exec|shell_exec|passthru|proc_open|popen|pcntl_exec|assert|create_function|call_user_func|call_user_func_array|preg_replace|file_put_contents|file_get_contents|fopen|fwrite|fputs|unlink|rmdir|mkdir|chmod|chown|symlink|readfile|move_uploaded_file|copy|rename|base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|phpinfo|posix_mkfifo|posix_geteuid|dl|mail|putenv|ini_set|apache_setenv)\s*\(|\b(?:include|include_once|require|require_once)(?:\s*\(|\s+[\'"$])|\$(?:_GET|_POST|_REQUEST|_FILES|_SERVER|_COOKIE|_SESSION|_ENV|GLOBALS)\b|`[\x20-\x5F\x61-\x7E]{1,120}`\s*[;?])/i', $content)) {
                return 'PHP short-open tag dengan payload eksekusi';
            }
            if (preg_match('/\b(?:eval|system|shell_exec|passthru|proc_open|popen|pcntl_exec|assert|create_function)\s*\(\s*(?:\$(?:_GET|_POST|_REQUEST|_FILES|_SERVER|_COOKIE|GLOBALS)|base64_decode|gzinflate|gzuncompress|str_rot13)/i', $content)) {
                return 'Fungsi RCE/Webshell PHP';
            }
            if (preg_match('/\$(?:_GET|_POST|_REQUEST|_FILES|_SERVER|_COOKIE|GLOBALS)\s*\[[^\]]+\]\s*\(/i', $content)) {
                return 'Dynamic variable function webshell';
            }
        }

        return null;
    }

    private static function validateMetadataAndBytes(
        string $origName,
        string $ext,
        string $realMime,
        string $fullBytes,
        array $allowedExtensions
    ): ?string {
        $safeLabel = strip_tags(basename($origName));

        // Normalisasi daftar ekstensi yang diizinkan (hapus wildcard '*' agar selalu strict whitelist)
        $effectiveAllowed = array_values(array_filter(
            array_map(fn ($e) => strtolower(trim((string) $e)), $allowedExtensions),
            fn ($e) => $e !== '' && $e !== '*'
        ));
        if (empty($effectiveAllowed)) {
            $effectiveAllowed = self::ALLOWED_EXTENSIONS;
        }

        if ($origName === '' || self::hasDangerousFilename($origName)) {
            self::logBlockedUpload($safeLabel, 'Nama file atau ekstensi ganda berbahaya');
            return 'Sistem Keamanan: File "' . $safeLabel . '" ditolak karena nama file atau ekstensi terdeteksi berbahaya.';
        }

        if ($ext === '' || !in_array($ext, $effectiveAllowed, true)) {
            self::logBlockedUpload($safeLabel, 'Ekstensi tidak diizinkan (' . $ext . ')');
            return 'Format file "' . $safeLabel . '" tidak sesuai! Hanya diizinkan format ' . strtoupper(implode(', ', $effectiveAllowed)) . '.';
        }

        // Scan seluruh byte file dari awal hingga akhir (tanpa batasan 256 KB)
        $maliciousReason = self::containsMaliciousContent($fullBytes);
        if ($maliciousReason !== null) {
            self::logBlockedUpload($safeLabel, 'Skrip berbahaya di dalam konten file (' . $maliciousReason . ')');
            return 'Sistem Keamanan Anti-Deface: File "' . $safeLabel . '" ditolak karena terdeteksi mengandung skrip berbahaya.';
        }

        // Verifikasi MIME dari finfo
        if ($realMime !== '') {
            $expectedMimes = self::ALLOWED_MIMES_BY_EXTENSION[$ext] ?? [];
            if (empty($expectedMimes) || !in_array($realMime, $expectedMimes, true)) {
                self::logBlockedUpload($safeLabel, 'MIME asli tidak sesuai ekstensi (' . $realMime . ' vs .' . $ext . ')');
                return 'Sistem Keamanan: Isi asli file "' . $safeLabel . '" (' . $realMime . ') tidak sesuai dengan format ekstensi .' . strtoupper($ext) . '.';
            }
        }

        // Verifikasi Magic Bytes & Struktur Internal File berdasarkan ekstensi
        $structureError = self::validateFileStructureByExtension($ext, $fullBytes, $safeLabel);
        if ($structureError !== null) {
            return $structureError;
        }

        return null;
    }

    private static function validateFileStructureByExtension(string $ext, string $bytes, string $safeLabel): ?string
    {
        // 1. Validasi Ketat File Gambar (Magic Bytes + getimagesizefromstring + GD Decode)
        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            if (!self::hasValidImageMagicBytes($ext, $bytes)) {
                self::logBlockedUpload($safeLabel, 'Header magic bytes gambar palsu pada .' . $ext);
                return 'Sistem Keamanan: File "' . $safeLabel . '" bukan gambar .' . strtoupper($ext) . ' yang asli (header file palsu).';
            }

            if (function_exists('getimagesizefromstring')) {
                $imgInfo = @getimagesizefromstring($bytes);
                if (!is_array($imgInfo) || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1) {
                    self::logBlockedUpload($safeLabel, 'Dimensi gambar tidak valid / polyglot pada .' . $ext);
                    return 'Sistem Keamanan: File "' . $safeLabel . '" ditolak karena struktur gambar rusak atau palsu.';
                }

                $detectedType = (int) ($imgInfo[2] ?? 0);
                $allowedImageTypes = match ($ext) {
                    'jpg', 'jpeg' => [IMAGETYPE_JPEG],
                    'png'         => [IMAGETYPE_PNG],
                    'gif'         => [IMAGETYPE_GIF],
                    'webp'        => defined('IMAGETYPE_WEBP') ? [IMAGETYPE_WEBP] : [],
                    'bmp'         => defined('IMAGETYPE_BMP') ? [IMAGETYPE_BMP] : [],
                    default       => [],
                };
                if (!empty($allowedImageTypes) && !in_array($detectedType, $allowedImageTypes, true)) {
                    self::logBlockedUpload($safeLabel, 'Tipe internal gambar tidak cocok dengan .' . $ext);
                    return 'Sistem Keamanan: Struktur internal gambar "' . $safeLabel . '" tidak cocok dengan ekstensi .' . strtoupper($ext) . '.';
                }
            }

            if (function_exists('imagecreatefromstring')) {
                $gdImg = @imagecreatefromstring($bytes);
                if ($gdImg === false) {
                    self::logBlockedUpload($safeLabel, 'Gagal didekode oleh mesin gambar GD (file gambar palsu/corrupt)');
                    return 'Sistem Keamanan: File "' . $safeLabel . '" gagal diverifikasi sebagai gambar utuh yang valid.';
                }
                @imagedestroy($gdImg);
            }

            return null;
        }

        // 2. Validasi Ketat File PDF
        if ($ext === 'pdf') {
            $head = substr($bytes, 0, 1024);
            if (!str_contains($head, '%PDF-')) {
                self::logBlockedUpload($safeLabel, 'Header %PDF- tidak ditemukan');
                return 'Sistem Keamanan: File "' . $safeLabel . '" bukan dokumen PDF yang valid.';
            }
            if (preg_match('/\/(?:JavaScript|JS|Launch|SubmitForm|ImportData|RichMedia)\b/i', $bytes)) {
                self::logBlockedUpload($safeLabel, 'PDF mengandung embedded JavaScript/Launch action berbahaya');
                return 'Sistem Keamanan: Dokumen PDF "' . $safeLabel . '" ditolak karena mengandung skrip aktif berbahaya.';
            }
            return null;
        }

        // 3. Validasi Ketat Dokumen Office Legacy OLE2 (.doc, .xls)
        if ($ext === 'doc' || $ext === 'xls') {
            $oleMagic = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
            if (!str_starts_with($bytes, $oleMagic)) {
                self::logBlockedUpload($safeLabel, 'Magic bytes OLE2 tidak valid untuk .' . $ext);
                return 'Sistem Keamanan: File "' . $safeLabel . '" bukan dokumen Microsoft Office (.' . strtoupper($ext) . ') yang asli.';
            }
            return null;
        }

        // 4. Validasi Ketat Dokumen Office Modern OOXML ZIP (.docx, .xlsx)
        if ($ext === 'docx' || $ext === 'xlsx') {
            if (!str_starts_with($bytes, "PK\x03\x04")) {
                self::logBlockedUpload($safeLabel, 'Header ZIP OOXML tidak valid untuk .' . $ext);
                return 'Sistem Keamanan: File "' . $safeLabel . '" bukan dokumen .' . strtoupper($ext) . ' yang asli.';
            }

            if (class_exists(\ZipArchive::class)) {
                $tmpZip = @tempnam(sys_get_temp_dir(), 'dmk_zip_check_');
                if ($tmpZip !== false) {
                    @file_put_contents($tmpZip, $bytes);
                    $zip = new \ZipArchive();
                    $openRes = $zip->open($tmpZip);
                    if ($openRes !== true) {
                        @unlink($tmpZip);
                        self::logBlockedUpload($safeLabel, 'Arsip OOXML rusak atau palsu');
                        return 'Sistem Keamanan: Struktur dokumen "' . $safeLabel . '" rusak atau tidak valid.';
                    }

                    $hasContentTypes = false;
                    $hasRequiredDir = false;
                    $requiredPrefix = $ext === 'docx' ? 'word/' : 'xl/';

                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $entryName = (string) $zip->getNameIndex($i);
                        if ($entryName === '[Content_Types].xml') {
                            $hasContentTypes = true;
                        }
                        if (str_starts_with($entryName, $requiredPrefix)) {
                            $hasRequiredDir = true;
                        }

                        if (str_contains($entryName, '..') || preg_match(self::OOXML_DANGEROUS_ENTRY_EXTENSIONS_REGEX, basename($entryName))) {
                            $zip->close();
                            @unlink($tmpZip);
                            self::logBlockedUpload($safeLabel, 'File berbahaya di dalam arsip .' . $ext . ' (' . $entryName . ')');
                            return 'Sistem Keamanan Anti-Deface: Dokumen "' . $safeLabel . '" ditolak karena menyembunyikan file berbahaya di dalamnya.';
                        }

                        $entryContent = (string) $zip->getFromIndex($i, 2097152);
                        $isXmlEntry = (bool) preg_match('/\.(?:xml|rels)$/i', basename($entryName));
                        $entryMalicious = self::containsMaliciousContent($entryContent, $isXmlEntry);
                        if ($entryMalicious !== null) {
                            $zip->close();
                            @unlink($tmpZip);
                            self::logBlockedUpload($safeLabel, 'Payload berbahaya di dalam komponen .' . $ext . ' (' . $entryName . ')');
                            return 'Sistem Keamanan Anti-Deface: Dokumen "' . $safeLabel . '" ditolak karena mengandung kode berbahaya di dalamnya.';
                        }
                    }

                    $zip->close();
                    @unlink($tmpZip);

                    if (!$hasContentTypes || !$hasRequiredDir) {
                        self::logBlockedUpload($safeLabel, 'Struktur internal OOXML .' . $ext . ' tidak lengkap (ZIP samaran)');
                        return 'Sistem Keamanan: File "' . $safeLabel . '" bukan dokumen Microsoft ' . ($ext === 'docx' ? 'Word' : 'Excel') . ' yang valid.';
                    }
                }
            }

            return null;
        }

        return null;
    }

    private static function hasValidImageMagicBytes(string $ext, string $bytes): bool
    {
        if (strlen($bytes) < 12) {
            return false;
        }

        return match ($ext) {
            'jpg', 'jpeg' => str_starts_with($bytes, "\xFF\xD8\xFF"),
            'png'         => str_starts_with($bytes, "\x89PNG\r\n\x1A\n"),
            'gif'         => str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a'),
            'webp'        => str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP',
            'bmp'         => str_starts_with($bytes, 'BM'),
            default       => false,
        };
    }

    private static function detectMimeFromFile(string $realPath): string
    {
        if (!function_exists('finfo_open')) {
            return '';
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            return '';
        }
        $mime = strtolower((string) finfo_file($finfo, $realPath));
        finfo_close($finfo);

        return $mime;
    }

    private static function detectMimeFromBytes(string $bytes): string
    {
        if (!function_exists('finfo_open')) {
            return '';
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            return '';
        }
        $mime = strtolower((string) finfo_buffer($finfo, $bytes));
        finfo_close($finfo);

        return $mime;
    }

    private static function logBlockedUpload(string $fileLabel, string $reason): void
    {
        try {
            if (!class_exists(RiwayatAktivitas::class)) {
                return;
            }
            $riwayat = new RiwayatAktivitas();
            $tbl = $riwayat->getTable();
            if (!Schema::hasTable($tbl)) {
                return;
            }
            $data = [];
            if (Schema::hasColumn($tbl, 'user_id')) {
                $data['user_id'] = Auth::check() ? Auth::id() : null;
            }
            if (Schema::hasColumn($tbl, 'aktivitas')) {
                $data['aktivitas'] = 'Proteksi Anti-Deface: Memblokir unggahan file (' . substr($fileLabel, 0, 80) . ') - ' . $reason;
            }
            if (Schema::hasColumn($tbl, 'modul')) {
                $data['modul'] = 'Keamanan Upload File';
            }
            if (Schema::hasColumn($tbl, 'status')) {
                $data['status'] = 'Peringatan';
            }
            $riwayat->forceFill($data)->save();
        } catch (\Throwable $e) {
        }
    }
}
