@once
<script>
    /*
     * Mengukur kecepatan unduh nyata ke server dengan mengambil file uji kecil (150 KB, tanpa cache).
     */
    window.pengukurJaringan = (function () {
        const URL_FILE_UJI = "{{ asset('speedtest.bin') }}";
        const KUNCI_HASIL = 'kecepatan_jaringan_terakhir';
        let sedangMengukur = false;
        let waktuMulaiData = 0;
        let byteDiterima = 0;
        let latensi = 0;
        let hasilTerakhir = '';

        try {
            hasilTerakhir = sessionStorage.getItem(KUNCI_HASIL) || '';
        } catch (e) {}

        function format(byte, durasiMs) {
            const kbps = (byte * 8) / Math.max(durasiMs, 10);
            const kecepatan = kbps >= 1000
                ? `${(kbps / 1000).toFixed(1).replace('.', ',')} Mbps`
                : `${Math.round(kbps)} Kbps`;

            return `${kecepatan} • ${latensi} ms`;
        }

        async function mulai() {
            if (sedangMengukur || !window.fetch) return;

            sedangMengukur = true;
            byteDiterima = 0;
            waktuMulaiData = 0;

            const pembatal = new AbortController();
            const batasWaktu = setTimeout(() => pembatal.abort(), 15000);
            const waktuMinta = performance.now();

            try {
                const respons = await window.fetch(`${URL_FILE_UJI}?t=${Date.now()}`, { cache: 'no-store', signal: pembatal.signal });
                if (!respons.ok) throw new Error('File uji tidak tersedia');

                waktuMulaiData = performance.now();
                latensi = Math.round(waktuMulaiData - waktuMinta);

                const pembaca = respons.body.getReader();
                for (let bagian = await pembaca.read(); !bagian.done; bagian = await pembaca.read()) {
                    byteDiterima += bagian.value.length;
                }

                hasilTerakhir = format(byteDiterima, performance.now() - waktuMulaiData);
                try {
                    sessionStorage.setItem(KUNCI_HASIL, hasilTerakhir);
                } catch (e) {}
            } catch (e) {
                hasilTerakhir = '';
            } finally {
                clearTimeout(batasWaktu);
                sedangMengukur = false;
            }
        }

        function teks() {
            if (navigator.onLine === false) return 'Tidak ada koneksi internet';

            // Pada jaringan lambat, angka diperbarui selagi file uji masih diunduh.
            const durasi = performance.now() - waktuMulaiData;
            if (sedangMengukur && waktuMulaiData && byteDiterima && durasi > 300) {
                return format(byteDiterima, durasi);
            }

            return hasilTerakhir || 'Mengukur kecepatan...';
        }

        return { mulai, teks };
    })();
</script>
@endonce
