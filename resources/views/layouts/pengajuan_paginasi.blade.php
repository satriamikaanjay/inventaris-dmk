@once
<style>
    .paginasi-pengajuan { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding: 12px 4px 0; font-size: 12.5px; color: #475569; }
    .paginasi-pengajuan-tombol { display: flex; flex-wrap: wrap; gap: 6px; }
    .paginasi-pengajuan button { min-width: 34px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #334155; font: inherit; font-weight: 600; cursor: pointer; }
    .paginasi-pengajuan button.aktif { background: #1a4f91; border-color: #1a4f91; color: #fff; }
    .paginasi-pengajuan button:disabled { opacity: 0.45; cursor: default; }
</style>
<script>
    window.paginasiPengajuan = (function () {
        const BARIS_PER_HALAMAN = 20;
        const halaman = {};
        const kunciFilter = {};

        document.addEventListener('click', function (e) {
            const tombol = e.target.closest('[data-halaman-pengajuan]');
            if (!tombol) return;

            halaman[tombol.dataset.jenis] = Number(tombol.dataset.halamanPengajuan);
            window.renderSemuaTabelPengajuan();
        });

        // Potong baris untuk halaman aktif dan gambar tombol halaman di bawah tabel.
        return function (jenis, baris, filter, tbody) {
            if (kunciFilter[jenis] !== filter) {
                kunciFilter[jenis] = filter;
                halaman[jenis] = 1;
            }

            const jumlahHalaman = Math.max(1, Math.ceil(baris.length / BARIS_PER_HALAMAN));
            const aktif = Math.min(Math.max(1, halaman[jenis] || 1), jumlahHalaman);
            halaman[jenis] = aktif;
            const awal = (aktif - 1) * BARIS_PER_HALAMAN;
            const potongan = baris.slice(awal, awal + BARIS_PER_HALAMAN);

            const wadahTabel = tbody.closest('.table-container');
            let nav = wadahTabel.parentElement.querySelector('.paginasi-pengajuan');
            if (!nav) {
                nav = document.createElement('nav');
                nav.className = 'paginasi-pengajuan';
                nav.setAttribute('aria-label', 'Halaman pengajuan');
                wadahTabel.after(nav);
            }

            const tombol = function (tujuan, label, kelas, mati) {
                return `<button type="button" class="${kelas}" data-jenis="${jenis}" data-halaman-pengajuan="${tujuan}" ${mati ? 'disabled' : ''}>${label}</button>`;
            };

            let nomor = '';
            let terlewat = false;
            for (let i = 1; i <= jumlahHalaman; i++) {
                if (i === 1 || i === jumlahHalaman || Math.abs(i - aktif) <= 2) {
                    nomor += tombol(i, i, i === aktif ? 'aktif' : '', false);
                    terlewat = false;
                } else if (!terlewat) {
                    nomor += '<span>…</span>';
                    terlewat = true;
                }
            }

            const isi = baris.length === 0 ? '' :
                `<span>Menampilkan ${awal + 1}–${awal + potongan.length} dari ${baris.length} pengajuan</span>` +
                (jumlahHalaman > 1
                    ? `<div class="paginasi-pengajuan-tombol">${tombol(aktif - 1, '‹', '', aktif === 1)}${nomor}${tombol(aktif + 1, '›', '', aktif === jumlahHalaman)}</div>`
                    : '');

            if (nav.innerHTML !== isi) nav.innerHTML = isi;

            return potongan;
        };
    })();
</script>
@endonce
