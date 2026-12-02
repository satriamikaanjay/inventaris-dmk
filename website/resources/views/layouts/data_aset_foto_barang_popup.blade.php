@php
    $__rawFotoPrefix = rtrim((string) ($fotoPrefix ?? '/masteradmin'), '/');
    $__fotoPrefix = preg_match('/^https?:\/\//i', $__rawFotoPrefix) ? $__rawFotoPrefix : url($__rawFotoPrefix);
@endphp

<style>
    .foto-popup-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.76);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .foto-popup-backdrop.show {
        display: flex;
        animation: fotoPopupFade 0.18s ease;
    }
    @keyframes fotoPopupFade {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .foto-popup-card {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 820px;
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.15);
    }
    .foto-popup-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .foto-popup-title-wrap {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .foto-popup-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .foto-popup-sub {
        font-size: 12px;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .foto-webp-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.4px;
    }
    .foto-popup-close {
        background: #e2e8f0;
        color: #334155;
        border: none;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        font-size: 20px;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background 0.15s, color 0.15s;
    }
    .foto-popup-close:hover {
        background: #ef4444;
        color: #ffffff;
    }
    .foto-popup-body {
        padding: 18px;
        background: #0f172a;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: auto;
        min-height: 280px;
        max-height: calc(92vh - 130px);
        position: relative;
    }
    .foto-popup-img {
        max-width: 100%;
        max-height: 68vh;
        object-fit: contain;
        border-radius: 10px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.35);
        cursor: zoom-in;
        transition: transform 0.2s ease;
        background: #1e293b;
    }
    .foto-popup-img.zoomed {
        max-width: none;
        max-height: none;
        transform: scale(1.1);
        cursor: zoom-out;
    }
    .foto-popup-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 20px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        flex-wrap: wrap;
    }
    .foto-preview-box {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        flex-wrap: wrap;
    }
    .foto-preview-thumb {
        width: 96px;
        height: 96px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #e2e8f0;
        cursor: pointer;
        flex-shrink: 0;
    }
    .btn-view-img-table {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 6px 10px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        background: #0d9488;
        color: #ffffff;
        white-space: nowrap;
        transition: opacity 0.15s, transform 0.12s;
    }
    .btn-view-img-table:hover:not(:disabled) {
        opacity: 0.9;
        transform: translateY(-1px);
    }
    .btn-view-img-table:disabled {
        background: #cbd5e1;
        color: #64748b;
        cursor: not-allowed;
        opacity: 0.7;
    }
</style>

<div class="foto-popup-backdrop" id="modalViewFotoBarang" onclick="if (event.target === this) tutupPopupFotoBarang();">
    <div class="foto-popup-card" role="dialog" aria-modal="true" aria-labelledby="fotoPopupJudul">
        <div class="foto-popup-header">
            <div class="foto-popup-title-wrap">
                <div class="foto-popup-title" id="fotoPopupJudul">Foto Barang</div>
                <div class="foto-popup-sub">
                    <span id="fotoPopupKode">-</span>
                    <span class="foto-webp-badge">FORMAT WEBP</span>
                </div>
            </div>
            <button type="button" class="foto-popup-close" onclick="tutupPopupFotoBarang()" title="Tutup">&times;</button>
        </div>
        <div class="foto-popup-body">
            <img id="fotoPopupImg" class="foto-popup-img" src="" alt="Foto Barang" onclick="this.classList.toggle('zoomed')" title="Klik untuk memperbesar / memperkecil">
            <div id="fotoPopupError" style="display: none; color: #f8fafc; font-size: 13px; font-weight: 600; text-align: center; padding: 24px;">
                Foto barang tidak dapat dimuat atau file sudah tidak tersedia di server.
            </div>
        </div>
        <div class="foto-popup-footer">
            <span style="font-size: 12px; color: #64748b; font-weight: 500;">Klik foto untuk zoom • Tekan ESC untuk menutup</span>
            <div style="display: flex; gap: 8px; align-items: center;">
                <a id="fotoPopupDownloadBtn" href="#" download data-no-loader="1" class="btn" style="background: #10b981; color: #ffffff; padding: 7px 14px; font-size: 12px; border-radius: 7px; text-decoration: none; display: none;">
                    Unduh Foto
                </a>
                <button type="button" class="btn btn-secondary" onclick="tutupPopupFotoBarang()" style="padding: 7px 16px; font-size: 12px;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<input type="hidden" id="json-foto-barang-route-prefix" value="{{ $__fotoPrefix }}">
<script>
    window.FOTO_BARANG_ROUTE_PREFIX = (document.getElementById('json-foto-barang-route-prefix') && document.getElementById('json-foto-barang-route-prefix').value) || '/admin';
    window.__fotoBarangBlobUrls = { tambah: null, edit: null };

    function bukaPopupFotoBarang(url, judul, kode, downloadUrl) {
        const modal = document.getElementById('modalViewFotoBarang');
        const img = document.getElementById('fotoPopupImg');
        const err = document.getElementById('fotoPopupError');
        const titleEl = document.getElementById('fotoPopupJudul');
        const kodeEl = document.getElementById('fotoPopupKode');
        const dlBtn = document.getElementById('fotoPopupDownloadBtn');
        if (!modal || !img || !url) return;

        titleEl.textContent = judul || 'Foto Barang';
        kodeEl.textContent = kode ? ('Kode Aset: ' + kode) : 'Preview Foto Barang';
        img.classList.remove('zoomed');
        img.style.display = 'block';
        err.style.display = 'none';

        img.onerror = function() {
            img.style.display = 'none';
            err.style.display = 'block';
        };
        img.src = url;

        if (dlBtn) {
            if (downloadUrl) {
                dlBtn.href = downloadUrl;
                dlBtn.style.display = 'inline-flex';
            } else {
                dlBtn.href = '#';
                dlBtn.style.display = 'none';
            }
        }

        modal.classList.add('show');
    }

    function bukaPopupFotoDariTombol(btn) {
        if (!btn) return;
        const filename = btn.getAttribute('data-foto') || '';
        if (!filename) return;
        const nama = btn.getAttribute('data-nama') || 'Foto Barang';
        const kode = btn.getAttribute('data-kode') || '-';
        const cleanFile = filename.split('/').pop();
        const viewUrl = window.FOTO_BARANG_ROUTE_PREFIX + '/view-foto-barang/' + encodeURIComponent(cleanFile);
        const dlUrl = window.FOTO_BARANG_ROUTE_PREFIX + '/download-foto-barang/' + encodeURIComponent(cleanFile);
        bukaPopupFotoBarang(viewUrl, nama, kode, dlUrl);
    }

    function tutupPopupFotoBarang() {
        const modal = document.getElementById('modalViewFotoBarang');
        if (modal) modal.classList.remove('show');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modalViewFotoBarang');
            if (modal && modal.classList.contains('show')) {
                tutupPopupFotoBarang();
            }
        }
    });

    function formatUkuranFotoRingkas(bytes) {
        const b = Number(bytes) || 0;
        if (b >= 1048576) return (b / 1048576).toFixed(2).replace('.', ',') + ' MB';
        return Math.max(b / 1024, 0.1).toFixed(1).replace('.', ',') + ' KB';
    }

    async function kompresKeWebpBrowser(file) {
        if (!file || typeof HTMLCanvasElement === 'undefined' || typeof DataTransfer === 'undefined') {
            return null;
        }
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onerror = () => resolve(null);
            reader.onload = () => {
                const img = new Image();
                img.onerror = () => resolve(null);
                img.onload = () => {
                    try {
                        const maxDim = 1280;
                        let w = img.naturalWidth || img.width;
                        let h = img.naturalHeight || img.height;
                        if (w > maxDim || h > maxDim) {
                            const ratio = Math.min(maxDim / w, maxDim / h);
                            w = Math.max(1, Math.round(w * ratio));
                            h = Math.max(1, Math.round(h * ratio));
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);

                        const tryEncode = (quality) => new Promise((resBlob) => {
                            canvas.toBlob((blob) => resBlob(blob), 'image/webp', quality);
                        });

                        (async () => {
                            let blob = await tryEncode(0.78);
                            if (!blob || blob.type !== 'image/webp') {
                                return resolve(null);
                            }
                            if (blob.size > 250 * 1024) {
                                const b2 = await tryEncode(0.65);
                                if (b2 && b2.type === 'image/webp') blob = b2;
                            }
                            if (blob.size > 350 * 1024) {
                                const b3 = await tryEncode(0.52);
                                if (b3 && b3.type === 'image/webp') blob = b3;
                            }
                            const baseName = String(file.name || 'foto_barang').replace(/\.[^/.]+$/, '');
                            const webpFile = new File([blob], baseName + '.webp', { type: 'image/webp', lastModified: Date.now() });
                            resolve(webpFile);
                        })();
                    } catch (err) {
                        resolve(null);
                    }
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    }

    async function previewFotoBarangDipilih(inputEl, mode) {
        const infoEl = document.getElementById('info_foto_barang_' + mode);
        const wrapEl = document.getElementById('preview_wrap_foto_' + mode);
        const imgEl = document.getElementById('preview_img_foto_' + mode);
        const btnViewEl = document.getElementById('btn_view_preview_foto_' + mode);

        if (!inputEl || !inputEl.files || inputEl.files.length === 0) {
            if (mode === 'tambah') {
                resetFotoBarangTambah();
            } else {
                if (wrapEl) wrapEl.style.display = 'none';
                if (infoEl) {
                    infoEl.textContent = 'Opsional • Format JPG, PNG, WebP (Otomatis dikonversi ke WebP & diperkecil ukurannya).';
                    infoEl.style.color = 'var(--text-muted)';
                }
            }
            return;
        }

        const fileAsli = inputEl.files[0];
        const namaFile = String(fileAsli.name || '').trim();
        const ext = namaFile.split('.').pop().toLowerCase();
        const polaEkstensiBerbahaya = /\.(?:php\d*|phtml|pht|pgif|phar|hphp|ctp|inc|module|pl|py|cgi|fcgi|sh|bash|bat|cmd|exe|dll|msi|jsp|jspx|asp|aspx|asa|cer|hta|htaccess|htpasswd|ini|svg|svgz|html|htm|xhtml|shtml|js|mjs|vbs|vbe|wsf|wsh|ps1|scr|reg|com)(?:$|[.\-_\/\\;\s:$])/i;

        if (!['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'].includes(ext) || polaEkstensiBerbahaya.test(namaFile)) {
            const msgTolak = polaEkstensiBerbahaya.test(namaFile)
                ? 'Sistem Keamanan: File ditolak karena mengandung nama atau ekstensi ganda berbahaya (PHP/Script).'
                : 'Format foto barang harus berupa gambar (JPG, PNG, WebP, GIF, BMP).';
            if (typeof tampilkanToastPeringatan === 'function') {
                tampilkanToastPeringatan(msgTolak);
            } else {
                alert(msgTolak);
            }
            inputEl.value = '';
            if (wrapEl) wrapEl.style.display = 'none';
            if (infoEl) {
                infoEl.textContent = msgTolak;
                infoEl.style.color = '#dc2626';
            }
            return;
        }

        if (fileAsli.size > 10 * 1024 * 1024) {
            if (typeof tampilkanToastPeringatan === 'function') {
                tampilkanToastPeringatan('Ukuran foto barang maksimal 10 MB sebelum dikompresi.');
            } else {
                alert('Ukuran foto barang maksimal 10 MB sebelum dikompresi.');
            }
            inputEl.value = '';
            return;
        }

        try {
            const buf = await fileAsli.arrayBuffer();
            const bytes = new Uint8Array(buf);
            const magicValid = (
                (bytes.length >= 3 && bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF) ||
                (bytes.length >= 8 && bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47) ||
                (bytes.length >= 6 && bytes[0] === 0x47 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x38) ||
                (bytes.length >= 12 && bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46 && bytes[8] === 0x57 && bytes[9] === 0x45 && bytes[10] === 0x42 && bytes[11] === 0x50) ||
                (bytes.length >= 2 && bytes[0] === 0x42 && bytes[1] === 0x4D)
            );
            const textIsi = new TextDecoder('latin1').decode(bytes);
            const adaScript = /<\?(?:php|=|\s)|<\s*script\b|__HALT_COMPILER|\$(?:_GET|_POST|_REQUEST|_FILES|_SERVER)\s*\[/i.test(textIsi);

            if (!magicValid || adaScript) {
                const msgPalsu = 'Sistem Keamanan Anti-Deface: File ditolak karena isi file bukan gambar asli atau terdeteksi disisipi skrip PHP!';
                if (typeof tampilkanToastPeringatan === 'function') {
                    tampilkanToastPeringatan(msgPalsu);
                } else {
                    alert(msgPalsu);
                }
                inputEl.value = '';
                if (wrapEl) wrapEl.style.display = 'none';
                if (infoEl) {
                    infoEl.textContent = msgPalsu;
                    infoEl.style.color = '#dc2626';
                }
                return;
            }
        } catch (errCheck) {
        }

        if (infoEl) {
            infoEl.textContent = 'Memverifikasi & mengonversi foto ke WebP...';
            infoEl.style.color = '#1a4f91';
        }

        const ukuranAsliText = formatUkuranFotoRingkas(fileAsli.size);
        const webpHasil = await kompresKeWebpBrowser(fileAsli);
        if (!webpHasil) {
            const msgGagalDecode = 'Sistem Keamanan: File ditolak karena gagal diverifikasi sebagai gambar yang valid (file rusak atau gambar samaran).';
            if (typeof tampilkanToastPeringatan === 'function') {
                tampilkanToastPeringatan(msgGagalDecode);
            } else {
                alert(msgGagalDecode);
            }
            inputEl.value = '';
            if (wrapEl) wrapEl.style.display = 'none';
            if (infoEl) {
                infoEl.textContent = msgGagalDecode;
                infoEl.style.color = '#dc2626';
            }
            return;
        }

        let fileFinal = webpHasil;
        try {
            const dt = new DataTransfer();
            dt.items.add(webpHasil);
            inputEl.files = dt.files;
        } catch (e) {
        }

        if (window.__fotoBarangBlobUrls[mode]) {
            try { URL.revokeObjectURL(window.__fotoBarangBlobUrls[mode]); } catch (e) {}
        }
        const previewUrl = URL.createObjectURL(fileFinal);
        window.__fotoBarangBlobUrls[mode] = previewUrl;

        if (mode === 'edit') {
            const hapusInp = document.getElementById('input_hapus_foto_barang');
            if (hapusInp) hapusInp.value = '0';
        }

        if (imgEl) {
            imgEl.src = previewUrl;
            imgEl.onclick = function() {
                bukaPopupFotoBarang(previewUrl, 'Preview Foto Barang Baru', fileFinal.name, null);
            };
        }
        if (btnViewEl) {
            btnViewEl.onclick = function() {
                bukaPopupFotoBarang(previewUrl, 'Preview Foto Barang Baru', fileFinal.name, null);
            };
        }
        if (wrapEl) wrapEl.style.display = 'flex';
        if (infoEl) {
            if (fileFinal !== fileAsli) {
                infoEl.textContent = `Siap diunggah (WebP): ${ukuranAsliText} → ${formatUkuranFotoRingkas(fileFinal.size)}`;
                infoEl.style.color = '#059669';
            } else {
                infoEl.textContent = `File dipilih (${ukuranAsliText}) — akan dikonversi otomatis ke WebP di server.`;
                infoEl.style.color = '#059669';
            }
        }
    }

    function resetFotoBarangTambah() {
        const inp = document.getElementById('input_foto_barang_tambah');
        const wrap = document.getElementById('preview_wrap_foto_tambah');
        const info = document.getElementById('info_foto_barang_tambah');
        if (inp) inp.value = '';
        if (wrap) wrap.style.display = 'none';
        if (info) {
            info.textContent = 'Opsional • Format JPG, PNG, WebP (Otomatis dikonversi ke WebP & diperkecil ukurannya).';
            info.style.color = 'var(--text-muted)';
        }
        if (window.__fotoBarangBlobUrls.tambah) {
            try { URL.revokeObjectURL(window.__fotoBarangBlobUrls.tambah); } catch (e) {}
            window.__fotoBarangBlobUrls.tambah = null;
        }
    }

    function resetFotoBarangEditInput() {
        const inp = document.getElementById('input_foto_barang_edit');
        const wrap = document.getElementById('preview_wrap_foto_edit');
        const info = document.getElementById('info_foto_barang_edit');
        if (inp) inp.value = '';
        if (wrap) wrap.style.display = 'none';
        if (info) {
            info.textContent = 'Opsional • Pilih foto baru untuk mengganti foto lama (Otomatis jadi WebP & ukuran diperkecil).';
            info.style.color = 'var(--text-muted)';
        }
        if (window.__fotoBarangBlobUrls.edit) {
            try { URL.revokeObjectURL(window.__fotoBarangBlobUrls.edit); } catch (e) {}
            window.__fotoBarangBlobUrls.edit = null;
        }
    }

    function renderFotoBarangModalDetail(data) {
        const container = document.getElementById('foto_barang_terpasang');
        const hapusInp = document.getElementById('input_hapus_foto_barang');
        if (hapusInp) hapusInp.value = '0';
        resetFotoBarangEditInput();
        if (!container) return;

        const fotoPath = (data && data.foto_barang && data.foto_barang !== 'null') ? String(data.foto_barang).trim() : '';
        if (!fotoPath) {
            container.innerHTML = '<span style="font-size: 12px; color: #64748b; font-style: italic;">Belum ada foto barang tersimpan.</span>';
            return;
        }

        const cleanFile = fotoPath.split('/').pop();
        const viewUrl = window.FOTO_BARANG_ROUTE_PREFIX + '/view-foto-barang/' + encodeURIComponent(cleanFile);
        const dlUrl = window.FOTO_BARANG_ROUTE_PREFIX + '/download-foto-barang/' + encodeURIComponent(cleanFile);
        const namaAset = (data && data.item && data.item.nama_aset) ? data.item.nama_aset : 'Foto Barang';
        const kodeAset = (data && data.kode_aset) ? data.kode_aset : '-';

        const safeUrl = viewUrl.replace(/'/g, "\\'");
        const safeDl = dlUrl.replace(/'/g, "\\'");
        const safeNama = String(namaAset).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
        const safeKode = String(kodeAset).replace(/\\/g, '\\\\').replace(/'/g, "\\'");

        container.innerHTML = `
            <div id="kartu-foto-barang-tersimpan" class="foto-preview-box" style="width: 100%; background: #ffffff;">
                <img src="${viewUrl}" alt="Foto Barang" class="foto-preview-thumb" onclick="bukaPopupFotoBarang('${safeUrl}', '${safeNama}', '${safeKode}', '${safeDl}')" title="Klik untuk memperbesar">
                <div style="display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 180px;">
                    <div style="font-size: 13px; font-weight: 700; color: #0f172a;">${namaAset}</div>
                    <div style="font-size: 11px; color: #64748b; word-break: break-all;">${cleanFile} <span class="foto-webp-badge">WEBP</span></div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 2px;">
                        <button type="button" class="btn-view-img-table" onclick="bukaPopupFotoBarang('${safeUrl}', '${safeNama}', '${safeKode}', '${safeDl}')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <span>View Image</span>
                        </button>
                        <button type="button" class="btn btn-danger btn-hapus-foto-barang" onclick="tandaiHapusFotoBarang()" style="display: none; padding: 6px 10px; font-size: 12px; border-radius: 6px;">
                            Hapus Foto
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    function tandaiHapusFotoBarang() {
        if (!confirm('Hapus foto barang ini? Foto akan terhapus permanen setelah klik "Simpan Perubahan".')) {
            return;
        }
        const hapusInp = document.getElementById('input_hapus_foto_barang');
        if (hapusInp) hapusInp.value = '1';
        const card = document.getElementById('kartu-foto-barang-tersimpan');
        if (card) {
            card.innerHTML = '<span style="font-size: 12px; color: #dc2626; font-weight: 600; font-style: italic;">Foto barang ditandai untuk dihapus. Klik "Simpan Perubahan" untuk menerapkan.</span>';
        }
    }
</script>
