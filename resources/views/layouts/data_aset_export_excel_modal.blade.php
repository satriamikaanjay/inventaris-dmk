@php
    $__isMasterExportExcel = request()->is('masteradmin*')
        || str_starts_with((string) optional(request()->route())->getName(), 'aset.');
    $__urlAmbilCabangExport = $__isMasterExportExcel
        ? route('aset.export.cabang')
        : route('admin.aset.export.cabang');
    $__urlProsesExportExcel = $__isMasterExportExcel
        ? route('aset.export.excel')
        : route('admin.aset.export.excel');
@endphp

<style>
    .export-cabang-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-height: 250px;
        overflow-y: auto;
        padding: 4px 2px;
    }
    .export-cabang-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 13px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.16s ease;
        user-select: none;
    }
    .export-cabang-option:hover:not(.is-empty) {
        border-color: #1F573F;
        background: #f0fdf4;
    }
    .export-cabang-option.is-selected {
        border-color: #1F573F;
        background: #ecfdf5;
        box-shadow: 0 0 0 3px rgba(31, 87, 63, 0.12);
    }
    .export-cabang-option.is-empty {
        opacity: 0.55;
        cursor: not-allowed;
        background: #f8fafc;
    }
    .export-cabang-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .export-cabang-left input[type="radio"] {
        width: 16px;
        height: 16px;
        accent-color: #1F573F;
        cursor: pointer;
        flex-shrink: 0;
    }
    .export-cabang-name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .export-cabang-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
    .export-cabang-badge {
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #1e293b;
        flex-shrink: 0;
    }
    .export-cabang-option.is-selected .export-cabang-badge {
        background: #1F573F;
        color: #ffffff;
    }
    .export-cabang-option.is-all {
        border-style: dashed;
        background: #f8fafc;
    }
    .export-cabang-option.is-all.is-selected {
        border-style: solid;
        background: #ecfdf5;
    }
    .export-loading-box {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 18px 14px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }
    .export-spinner {
        width: 18px;
        height: 18px;
        border: 2.5px solid #cbd5e1;
        border-top-color: #1F573F;
        border-radius: 50%;
        animation: exportSpin 0.7s linear infinite;
        flex-shrink: 0;
    }
    @keyframes exportSpin {
        to { transform: rotate(360deg); }
    }
    .toast-export-floating {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 99999;
        background: #1F573F;
        color: #ffffff;
        padding: 12px 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.22);
        display: flex;
        align-items: center;
        gap: 10px;
        opacity: 0;
        transform: translateY(-10px);
        transition: all 0.22s ease;
        pointer-events: none;
    }
    .toast-export-floating.show {
        opacity: 1;
        transform: translateY(0);
    }
</style>

<div class="modal-backdrop" id="modalExportExcel" data-url-cabang="{{ $__urlAmbilCabangExport }}" data-url-excel="{{ $__urlProsesExportExcel }}">
    <div class="modal-container" style="max-width: 580px;">
        <div class="modal-header">
            <h3 style="display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1F573F" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                <span>Export / Cetak Excel Data Aset</span>
            </h3>
            <button type="button" class="btn-close-modal" onclick="tutupModalPilihCabangExcel()">&times;</button>
        </div>

        <form id="form-export-excel-cabang" onsubmit="prosesDownloadExcelCabang(event)" style="display: flex; flex-direction: column; overflow: hidden; max-height: calc(92vh - 65px);">
            <div class="modal-body" style="padding: 20px 24px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px;">
                <div style="padding: 11px 14px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; font-size: 12px; color: #065f46; line-height: 1.5;">
                    Pilih <b>Cabang</b> yang datanya ingin dicetak terlebih dahulu. File <b>.xlsx</b> akan dihasilkan sesuai format resmi <b>Daftar Inventaris Kantor DMK</b> (lengkap dengan logo, metadata cabang, dan status aset).
                </div>

                <div id="export-cabang-loading" class="export-loading-box">
                    <span class="export-spinner"></span>
                    <span>Mengambil daftar cabang terbaru dari server...</span>
                </div>

                <div id="export-excel-error" style="display: none; padding: 10px 13px; border-radius: 8px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 12.5px; font-weight: 600;"></div>

                <div id="export-cabang-container" style="display: none; flex-direction: column; gap: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                        <label style="font-size: 12.5px; font-weight: 700; color: #1e293b;">Pilih Cabang yang Akan Dicetak <span style="color: #dc2626;">*</span></label>
                        <input type="text" id="filter-cabang-export" placeholder="Cari nama cabang..." autocomplete="off" oninput="saringOpsiCabangExport(this.value)" style="width: 195px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 12px;">
                    </div>

                    <div id="export-cabang-list" class="export-cabang-list"></div>

                    <div id="wrap-export-ikut-filter" style="display: none; padding: 10px 12px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px;">
                        <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; font-size: 12px; color: #1e3a8a; line-height: 1.45;">
                            <input type="checkbox" id="export_excel_ikut_filter" onchange="renderDaftarCabangExport()" style="margin-top: 2px; accent-color: #1d4ed8;">
                            <span>Terapkan filter pencarian/tipe yang sedang aktif pada tabel (<span id="label-filter-aktif-export" style="font-weight: 700;"></span>)</span>
                        </label>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 2px;">
                        <div class="form-group">
                            <label style="font-size: 12px; font-weight: 600; color: #334155;">PIC (Opsional)</label>
                            <input type="text" id="export_excel_pic" placeholder="Kosongkan / Nama PIC" maxlength="100" style="padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px;">
                        </div>
                        <div class="form-group">
                            <label style="font-size: 12px; font-weight: 600; color: #334155;">Sumber Harga Default</label>
                            <input type="text" id="export_excel_sumber_harga" value="Google" placeholder="Google" maxlength="100" style="padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span id="status-pilihan-cabang-export" style="font-size: 12px; color: #475569; font-weight: 600;">Belum ada cabang dipilih</span>
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="tutupModalPilihCabangExcel()">Batal</button>
                    <button type="submit" id="btn-proses-export-excel" class="btn" disabled style="background: #1F573F; color: #ffffff; border: none; opacity: 0.55; cursor: not-allowed; display: inline-flex; align-items: center; gap: 7px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Cetak Excel (.xlsx)</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const modalRootEl = document.getElementById('modalExportExcel');
        const URL_AMBIL_CABANG_EXPORT = modalRootEl ? (modalRootEl.getAttribute('data-url-cabang') || '') : '';
        const URL_PROSES_EXPORT_EXCEL = modalRootEl ? (modalRootEl.getAttribute('data-url-excel') || '') : '';

        let dataCabangExportCache = [];
        let totalSemuaAsetExport = 0;
        let totalTerfilterExport = 0;
        let cabangTerpilihExport = '';
        let kataCariCabangExport = '';
        let sedangMengunduhExcel = false;

        function ambilFilterHalamanSaatIni() {
            const params = new URLSearchParams(window.location.search);
            const search = (document.getElementById('searchAset')?.value ?? params.get('search') ?? '').trim();
            const filterTipe = (document.getElementById('filterTipe')?.value ?? params.get('filter_tipe') ?? '').trim();
            const tambahan = ['filter_cabang', 'filter_tahun', 'filter_bulan']
                .map(kunci => [kunci, (params.get(kunci) || '').trim()])
                .filter(([, nilai]) => nilai !== '');
            const adaFilter = search !== '' || (filterTipe !== '' && filterTipe !== 'Semua') || tambahan.length > 0;
            return { search, filterTipe, tambahan, adaFilter };
        }

        function tampilkanErrorExport(pesan) {
            const box = document.getElementById('export-excel-error');
            if (!box) return;
            if (!pesan) {
                box.style.display = 'none';
                box.textContent = '';
                return;
            }
            box.textContent = pesan;
            box.style.display = 'block';
        }

        function perbaruiTombolSubmitExport() {
            const btn = document.getElementById('btn-proses-export-excel');
            const labelStatus = document.getElementById('status-pilihan-cabang-export');
            if (!btn) return;

            if (sedangMengunduhExcel) {
                btn.disabled = true;
                btn.style.opacity = '0.75';
                btn.style.cursor = 'wait';
                return;
            }

            if (cabangTerpilihExport === '') {
                btn.disabled = true;
                btn.style.opacity = '0.55';
                btn.style.cursor = 'not-allowed';
                if (labelStatus) labelStatus.textContent = 'Pilih cabang terlebih dahulu';
                return;
            }

            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';

            if (labelStatus) {
                if (cabangTerpilihExport === 'all') {
                    labelStatus.textContent = 'Siap cetak: Semua Cabang (Multi-Sheet)';
                } else {
                    const found = dataCabangExportCache.find(c => String(c.id) === String(cabangTerpilihExport));
                    labelStatus.textContent = found ? ('Cabang dipilih: ' + found.nama_cabang) : 'Cabang siap dicetak';
                }
            }
        }

        function pakaiFilterAktifUntukHitungan() {
            const cb = document.getElementById('export_excel_ikut_filter');
            return !!(cb && cb.checked);
        }

        window.renderDaftarCabangExport = function () {
            const listEl = document.getElementById('export-cabang-list');
            if (!listEl) return;
            listEl.innerHTML = '';

            const pakaiFilter = pakaiFilterAktifUntukHitungan();
            const q = kataCariCabangExport.toLowerCase();

            const totalSemua = pakaiFilter ? totalTerfilterExport : totalSemuaAsetExport;
            const cabTerisiCount = dataCabangExportCache.filter(c => (pakaiFilter ? c.filtered_aset : c.total_aset) > 0).length;

            if (q === '') {
                const allRow = document.createElement('label');
                allRow.className = 'export-cabang-option is-all'
                    + (cabangTerpilihExport === 'all' ? ' is-selected' : '')
                    + (totalSemua <= 0 ? ' is-empty' : '');

                const left = document.createElement('div');
                left.className = 'export-cabang-left';

                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = 'cabang_export_pilihan';
                radio.value = 'all';
                radio.disabled = totalSemua <= 0;
                radio.checked = cabangTerpilihExport === 'all';
                radio.addEventListener('change', function () {
                    if (this.checked) pilihCabangUntukExport('all');
                });

                const textWrap = document.createElement('div');
                const title = document.createElement('div');
                title.className = 'export-cabang-name';
                title.textContent = 'Semua Cabang (Pisah Sheet per Cabang)';
                const sub = document.createElement('div');
                sub.className = 'export-cabang-sub';
                sub.textContent = cabTerisiCount + ' cabang aktif • Setiap cabang dibuatkan tab sheet terpisah';
                textWrap.appendChild(title);
                textWrap.appendChild(sub);

                left.appendChild(radio);
                left.appendChild(textWrap);

                const badge = document.createElement('span');
                badge.className = 'export-cabang-badge';
                badge.textContent = totalSemua.toLocaleString('id-ID') + ' Aset';

                allRow.appendChild(left);
                allRow.appendChild(badge);
                listEl.appendChild(allRow);
            }

            const terfilterList = dataCabangExportCache.filter(c => c.nama_cabang.toLowerCase().includes(q));
            if (terfilterList.length === 0) {
                const emptyNotice = document.createElement('div');
                emptyNotice.style.cssText = 'padding: 16px; text-align: center; font-size: 12.5px; color: #64748b; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;';
                emptyNotice.textContent = 'Cabang dengan nama tersebut tidak ditemukan.';
                listEl.appendChild(emptyNotice);
            } else {
                terfilterList.forEach(function (cab) {
                    const jml = pakaiFilter ? cab.filtered_aset : cab.total_aset;
                    const idStr = String(cab.id);
                    const isKosong = jml <= 0;

                    if (isKosong && cabangTerpilihExport === idStr) {
                        cabangTerpilihExport = '';
                    }

                    const opt = document.createElement('label');
                    opt.className = 'export-cabang-option'
                        + (cabangTerpilihExport === idStr ? ' is-selected' : '')
                        + (isKosong ? ' is-empty' : '');

                    const left = document.createElement('div');
                    left.className = 'export-cabang-left';

                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = 'cabang_export_pilihan';
                    radio.value = idStr;
                    radio.disabled = isKosong;
                    radio.checked = cabangTerpilihExport === idStr;
                    radio.addEventListener('change', function () {
                        if (this.checked) pilihCabangUntukExport(idStr);
                    });

                    const textWrap = document.createElement('div');
                    const title = document.createElement('div');
                    title.className = 'export-cabang-name';
                    title.textContent = cab.nama_cabang;
                    const sub = document.createElement('div');
                    sub.className = 'export-cabang-sub';
                    sub.textContent = isKosong
                        ? 'Belum ada data aset di cabang ini'
                        : ('Sheet: Inventaris DMK (' + cab.nama_cabang + ')');
                    textWrap.appendChild(title);
                    textWrap.appendChild(sub);

                    left.appendChild(radio);
                    left.appendChild(textWrap);

                    const badge = document.createElement('span');
                    badge.className = 'export-cabang-badge';
                    badge.textContent = jml.toLocaleString('id-ID') + ' Aset';

                    opt.appendChild(left);
                    opt.appendChild(badge);
                    listEl.appendChild(opt);
                });
            }

            if (totalSemua <= 0 && cabangTerpilihExport === 'all') {
                cabangTerpilihExport = '';
            }
            perbaruiTombolSubmitExport();
        };

        function pilihCabangUntukExport(val) {
            cabangTerpilihExport = String(val || '');
            tampilkanErrorExport('');
            window.renderDaftarCabangExport();
        }

        window.saringOpsiCabangExport = function (teks) {
            kataCariCabangExport = String(teks || '').trim();
            window.renderDaftarCabangExport();
        };

        window.bukaModalPilihCabangExcel = async function () {
            const modalEl = document.getElementById('modalExportExcel');
            const loadingEl = document.getElementById('export-cabang-loading');
            const containerEl = document.getElementById('export-cabang-container');
            const filterSearchInput = document.getElementById('filter-cabang-export');
            const filterCheckWrap = document.getElementById('wrap-export-ikut-filter');
            const filterCheck = document.getElementById('export_excel_ikut_filter');
            const labelFilter = document.getElementById('label-filter-aktif-export');

            if (!modalEl) return;

            cabangTerpilihExport = '';
            kataCariCabangExport = '';
            if (filterSearchInput) filterSearchInput.value = '';
            tampilkanErrorExport('');
            if (loadingEl) loadingEl.style.display = 'flex';
            if (containerEl) containerEl.style.display = 'none';
            perbaruiTombolSubmitExport();

            modalEl.classList.add('show');

            const fAktif = ambilFilterHalamanSaatIni();
            if (filterCheckWrap && filterCheck) {
                if (fAktif.adaFilter) {
                    const bagian = [];
                    if (fAktif.search !== '') bagian.push('Kata kunci: "' + fAktif.search + '"');
                    if (fAktif.filterTipe !== '' && fAktif.filterTipe !== 'Semua') bagian.push('Tipe: ' + fAktif.filterTipe);
                    fAktif.tambahan.forEach(([kunci]) => {
                        const sel = document.querySelector('select[name="' + kunci + '"]');
                        if (sel && sel.selectedIndex >= 0) bagian.push(sel.options[sel.selectedIndex].text);
                    });
                    if (labelFilter) labelFilter.textContent = bagian.join(', ');
                    filterCheck.checked = false;
                    filterCheckWrap.style.display = 'block';
                } else {
                    filterCheck.checked = false;
                    filterCheckWrap.style.display = 'none';
                }
            }

            try {
                const urlFetch = new URL(URL_AMBIL_CABANG_EXPORT, window.location.origin);
                if (fAktif.search !== '') urlFetch.searchParams.set('search', fAktif.search);
                if (fAktif.filterTipe !== '') urlFetch.searchParams.set('filter_tipe', fAktif.filterTipe);
                fAktif.tambahan.forEach(([kunci, nilai]) => urlFetch.searchParams.set(kunci, nilai));

                const resp = await fetch(urlFetch.toString(), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const json = await resp.json();
                if (!resp.ok || !json || !json.success) {
                    throw new Error((json && json.message) ? json.message : 'Gagal mengambil daftar cabang.');
                }

                dataCabangExportCache = Array.isArray(json.cabangs) ? json.cabangs : [];
                totalSemuaAsetExport = parseInt(json.total_semua_aset || 0, 10) || 0;
                totalTerfilterExport = parseInt(json.total_terfilter || 0, 10) || 0;

                if (loadingEl) loadingEl.style.display = 'none';
                if (containerEl) containerEl.style.display = 'flex';

                if (dataCabangExportCache.length === 0) {
                    tampilkanErrorExport('Belum ada data cabang terdaftar di sistem.');
                } else {
                    window.renderDaftarCabangExport();
                }
            } catch (err) {
                if (loadingEl) loadingEl.style.display = 'none';
                tampilkanErrorExport(err && err.message ? err.message : 'Terjadi kesalahan saat mengambil data cabang.');
            }
        };

        window.tutupModalPilihCabangExcel = function () {
            if (sedangMengunduhExcel) return;
            const modalEl = document.getElementById('modalExportExcel');
            if (modalEl) modalEl.classList.remove('show');
        };

        function tampilkanToastExportSukses(pesan) {
            let toast = document.getElementById('toast-export-excel-floating');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'toast-export-excel-floating';
                toast.className = 'toast-export-floating';
                document.body.appendChild(toast);
            }
            toast.textContent = pesan;
            toast.classList.add('show');
            setTimeout(function () {
                toast.classList.remove('show');
            }, 3400);
        }

        function ekstrakNamaFileHeader(disposition) {
            if (!disposition) return '';
            const utfMatch = disposition.match(/filename\*\s*=\s*UTF-8''([^;]+)/i);
            if (utfMatch && utfMatch[1]) {
                try { return decodeURIComponent(utfMatch[1].replace(/["']/g, '')); } catch (e) {}
            }
            const stdMatch = disposition.match(/filename\s*=\s*"?([^";]+)"?/i);
            return stdMatch && stdMatch[1] ? stdMatch[1].trim() : '';
        }

        window.prosesDownloadExcelCabang = async function (event) {
            if (event) event.preventDefault();
            if (sedangMengunduhExcel) return;

            if (cabangTerpilihExport === '') {
                tampilkanErrorExport('Silakan pilih cabang yang ingin dicetak terlebih dahulu.');
                return;
            }

            const btn = document.getElementById('btn-proses-export-excel');
            const htmlAsli = btn ? btn.innerHTML : '';

            sedangMengunduhExcel = true;
            tampilkanErrorExport('');
            perbaruiTombolSubmitExport();
            if (btn) {
                btn.innerHTML = '<span class="export-spinner" style="width:14px;height:14px;border-width:2px;border-color:rgba(255,255,255,0.35);border-top-color:#ffffff;"></span><span>Menyiapkan Excel...</span>';
            }

            try {
                const fAktif = ambilFilterHalamanSaatIni();
                const urlExport = new URL(URL_PROSES_EXPORT_EXCEL, window.location.origin);
                urlExport.searchParams.set('cabang_id', cabangTerpilihExport);

                const picVal = (document.getElementById('export_excel_pic')?.value || '').trim();
                const sumberVal = (document.getElementById('export_excel_sumber_harga')?.value || '').trim();
                if (picVal !== '') urlExport.searchParams.set('pic', picVal);
                if (sumberVal !== '') urlExport.searchParams.set('sumber_harga', sumberVal);

                if (pakaiFilterAktifUntukHitungan() && fAktif.adaFilter) {
                    urlExport.searchParams.set('terapkan_filter', '1');
                    if (fAktif.search !== '') urlExport.searchParams.set('search', fAktif.search);
                    if (fAktif.filterTipe !== '') urlExport.searchParams.set('filter_tipe', fAktif.filterTipe);
                    fAktif.tambahan.forEach(([kunci, nilai]) => urlExport.searchParams.set(kunci, nilai));
                }

                const resp = await fetch(urlExport.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const contentType = (resp.headers.get('Content-Type') || '').toLowerCase();
                if (!resp.ok || contentType.includes('application/json')) {
                    let msg = 'Gagal mencetak file Excel.';
                    try {
                        const errJson = await resp.json();
                        if (errJson && errJson.message) msg = errJson.message;
                    } catch (e) {}
                    throw new Error(msg);
                }

                const blob = await resp.blob();
                const namaFile = ekstrakNamaFileHeader(resp.headers.get('Content-Disposition'))
                    || 'Daftar_Inventaris_DMK.xlsx';

                const urlObj = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = urlObj;
                link.download = namaFile;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                setTimeout(function () { window.URL.revokeObjectURL(urlObj); }, 2500);

                sedangMengunduhExcel = false;
                if (btn) btn.innerHTML = htmlAsli;
                window.tutupModalPilihCabangExcel();

                const labelTarget = cabangTerpilihExport === 'all'
                    ? 'Semua Cabang'
                    : ((dataCabangExportCache.find(c => String(c.id) === String(cabangTerpilihExport)) || {}).nama_cabang || 'Cabang');
                tampilkanToastExportSukses('File Excel "' + labelTarget + '" berhasil diunduh.');
            } catch (err) {
                sedangMengunduhExcel = false;
                if (btn) btn.innerHTML = htmlAsli;
                perbaruiTombolSubmitExport();
                tampilkanErrorExport(err && err.message ? err.message : 'Gagal membuat file Excel.');
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('modalExportExcel');
            if (modalEl) {
                modalEl.addEventListener('click', function (e) {
                    if (e.target === modalEl) {
                        window.tutupModalPilihCabangExcel();
                    }
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && document.getElementById('modalExportExcel')?.classList.contains('show')) {
                    window.tutupModalPilihCabangExcel();
                }
            });
        });
    })();
</script>
