@once
<script>
(function () {
    let totalTerfilterAset = parseInt(document.getElementById('json-total-terfilter')?.value || '0', 10) || 0;
    const bulkDeleteEndpoint = document.getElementById('json-bulk-delete-url')?.value || '';
    const curSearchParamsAset = new URLSearchParams(window.location.search);
    const selectAllStorageKey = 'dmk_aset_selall_' + window.location.pathname
        + '::' + (curSearchParamsAset.get('search') || '')
        + '::' + (curSearchParamsAset.get('filter_tipe') || 'Semua')
        + '::' + ['filter_cabang', 'filter_tahun', 'filter_bulan'].map(function (k) { return curSearchParamsAset.get(k) || ''; }).join(',');

    let selectAllAcrossPages = false;
    const excludedBulkIds = new Set();

    function simpanStatePilihSemua(viaPagination = false) {
        try {
            if (!selectAllAcrossPages) {
                sessionStorage.removeItem(selectAllStorageKey);
                return;
            }
            sessionStorage.setItem(selectAllStorageKey, JSON.stringify({
                active: true,
                excluded: Array.from(excludedBulkIds),
                viaPagination: !!viaPagination
            }));
        } catch (e) {}
    }

    function ambilCheckboxAsetTerlihat() {
        return Array.from(document.querySelectorAll('.check-item-aset')).filter(function (c) {
            const tr = c.closest('tr');
            return !tr || tr.style.display !== 'none';
        });
    }

    function hitungTotalAsetTerpilih() {
        const visibleChks = ambilCheckboxAsetTerlihat();
        if (selectAllAcrossPages) {
            const baseTotal = Math.max(totalTerfilterAset, visibleChks.length);
            return Math.max(0, baseTotal - excludedBulkIds.size);
        }
        return visibleChks.filter(function (c) { return c.checked; }).length;
    }

    window.__isSelectAllAcrossPages = function () {
        return selectAllAcrossPages;
    };

    window.__setTotalTerfilterAset = function (val) {
        totalTerfilterAset = parseInt(val || '0', 10) || 0;
    };

    window.togglePilihSemuaAset = function (masterChk) {
        const isChecked = !!(masterChk && masterChk.checked);
        const visibleChks = ambilCheckboxAsetTerlihat();

        if (isChecked) {
            selectAllAcrossPages = true;
            excludedBulkIds.clear();
            visibleChks.forEach(function (chk) {
                chk.checked = true;
                const tr = chk.closest('tr');
                if (tr) tr.classList.add('row-checked');
            });
        } else {
            selectAllAcrossPages = false;
            excludedBulkIds.clear();
            document.querySelectorAll('.check-item-aset').forEach(function (chk) {
                chk.checked = false;
                const tr = chk.closest('tr');
                if (tr) tr.classList.remove('row-checked');
            });
        }
        window.perbaruiStatusChecklistAset();
    };

    window.batalkanPilihSemuaAset = function () {
        const masterChk = document.getElementById('checkAllAset');
        if (masterChk) masterChk.checked = false;
        selectAllAcrossPages = false;
        excludedBulkIds.clear();
        document.querySelectorAll('.check-item-aset').forEach(function (chk) {
            chk.checked = false;
            const tr = chk.closest('tr');
            if (tr) tr.classList.remove('row-checked');
        });
        simpanStatePilihSemua(false);
        window.perbaruiStatusChecklistAset();
    };

    window.pilihSemuaLagiAset = function () {
        const masterChk = document.getElementById('checkAllAset');
        if (masterChk) {
            masterChk.checked = true;
            window.togglePilihSemuaAset(masterChk);
        }
    };

    window.perbaruiStatusChecklistAset = function () {
        const semuaChk = ambilCheckboxAsetTerlihat();

        if (selectAllAcrossPages) {
            semuaChk.forEach(function (chk) {
                const idStr = String(chk.value);
                if (chk.checked) {
                    excludedBulkIds.delete(idStr);
                } else {
                    excludedBulkIds.add(idStr);
                }
            });
        }

        const terpilihLayar = semuaChk.filter(function (c) { return c.checked; });

        document.querySelectorAll('.check-item-aset').forEach(function (chk) {
            const tr = chk.closest('tr');
            if (tr) tr.classList.toggle('row-checked', chk.checked);
        });

        const totalTerpilih = selectAllAcrossPages
            ? Math.max(0, Math.max(totalTerfilterAset, semuaChk.length) - excludedBulkIds.size)
            : terpilihLayar.length;

        if (selectAllAcrossPages && totalTerpilih === 0) {
            selectAllAcrossPages = false;
            excludedBulkIds.clear();
        }

        simpanStatePilihSemua(false);

        const masterChk = document.getElementById('checkAllAset');
        if (masterChk) {
            if (selectAllAcrossPages) {
                masterChk.checked = excludedBulkIds.size === 0 && totalTerpilih > 0;
                masterChk.indeterminate = excludedBulkIds.size > 0 && totalTerpilih > 0;
            } else {
                masterChk.checked = semuaChk.length > 0 && terpilihLayar.length === semuaChk.length;
                masterChk.indeterminate = terpilihLayar.length > 0 && terpilihLayar.length < semuaChk.length;
            }
        }

        const labelBtn = document.getElementById('teks-btn-hapus-checklist');
        if (labelBtn) {
            const semuaDataTercentang = (selectAllAcrossPages && excludedBulkIds.size === 0)
                || (totalTerfilterAset > 0 && totalTerpilih >= totalTerfilterAset);
            if (totalTerpilih <= 0) {
                labelBtn.textContent = 'Hapus Aset';
            } else if (semuaDataTercentang) {
                labelBtn.textContent = `Hapus Semua (${totalTerpilih} Aset)`;
            } else {
                labelBtn.textContent = `Hapus Aset (${totalTerpilih} Terpilih)`;
            }
        }

        const banner = document.getElementById('info-pilih-semua-aset');
        if (banner) {
            if (selectAllAcrossPages && totalTerpilih > 0) {
                const totalAll = Math.max(totalTerfilterAset, semuaChk.length);
                if (excludedBulkIds.size === 0) {
                    banner.innerHTML = `<span>✓ Seluruh <strong>${totalTerpilih} aset</strong> di semua halaman sudah tercentang.</span>`
                        + `<button type="button" onclick="batalkanPilihSemuaAset()" style="background:#fff;border:1px solid #93c5fd;color:#1d4ed8;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;">Batalkan Pilih Semua</button>`;
                } else {
                    banner.innerHTML = `<span><strong>${totalTerpilih} dari ${totalAll} aset</strong> di semua halaman terpilih (${excludedBulkIds.size} dikecualikan).</span>`
                        + `<div style="display:flex;gap:8px;flex-wrap:wrap;">`
                        + `<button type="button" onclick="pilihSemuaLagiAset()" style="background:#1d4ed8;border:none;color:#fff;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;">Centang Semua (${totalAll})</button>`
                        + `<button type="button" onclick="batalkanPilihSemuaAset()" style="background:#fff;border:1px solid #93c5fd;color:#1d4ed8;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;">Batalkan</button>`
                        + `</div>`;
                }
                banner.style.display = 'flex';
            } else {
                banner.style.display = 'none';
                banner.innerHTML = '';
            }
        }
    };

    window.prosesHapusAsetChecklist = async function () {
        const terpilih = Array.from(document.querySelectorAll('.check-item-aset:checked'));
        const effectiveCount = hitungTotalAsetTerpilih();

        if (effectiveCount === 0) {
            if (typeof tampilkanToastPeringatan === 'function') {
                tampilkanToastPeringatan('Pilih aset yang mau dihapus');
            }
            document.querySelectorAll('.aset-checkbox').forEach(function (chk) {
                chk.classList.remove('highlight-warning');
                void chk.offsetWidth;
                chk.classList.add('highlight-warning');
                setTimeout(function () { chk.classList.remove('highlight-warning'); }, 1000);
            });
            return false;
        }

        const ids = terpilih.map(function (chk) { return chk.value; });
        const kodes = terpilih.map(function (chk) { return chk.getAttribute('data-kode') || chk.value; }).slice(0, 5);
        const infoKode = kodes.join(', ') + (effectiveCount > 5 ? ', ...' : '');

        let pesanKonfirmasi = '';
        if (selectAllAcrossPages) {
            pesanKonfirmasi = excludedBulkIds.size === 0
                ? `PERINGATAN: Anda akan menghapus SELURUH ${effectiveCount} data aset di semua halaman secara permanen! Aksi ini tidak dapat dibatalkan. Lanjutkan?`
                : `Apakah Anda yakin ingin menghapus ${effectiveCount} dari ${Math.max(totalTerfilterAset, effectiveCount)} data aset terpilih di semua halaman secara permanen?`;
        } else {
            pesanKonfirmasi = `Apakah Anda yakin ingin menghapus ${effectiveCount} data aset yang dipilih (${infoKode}) secara permanen?`;
        }

        if (!confirm(pesanKonfirmasi)) {
            return false;
        }

        if (typeof window.tampilkanLoadingPindahHalaman === 'function') {
            window.tampilkanLoadingPindahHalaman(`Menghapus ${effectiveCount} Data Aset...`, 'Mohon tunggu, sedang menghapus data aset terpilih dari server.');
        }

        const curSearch = curSearchParamsAset.get('search') || '';
        const curFilterTipe = curSearchParamsAset.get('filter_tipe') || '';
        const csrfToken = document.querySelector('#form-delete-fisik input[name="_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || '';

        if (bulkDeleteEndpoint && csrfToken) {
            try {
                const resDel = await fetch(bulkDeleteEndpoint, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        select_all: selectAllAcrossPages,
                        ids: selectAllAcrossPages ? [] : ids,
                        excluded_ids: selectAllAcrossPages ? Array.from(excludedBulkIds) : [],
                        search: curSearch,
                        filter_tipe: curFilterTipe,
                        filter_cabang: curSearchParamsAset.get('filter_cabang') || '',
                        filter_tahun: curSearchParamsAset.get('filter_tahun') || '',
                        filter_bulan: curSearchParamsAset.get('filter_bulan') || ''
                    })
                });

                if (resDel.ok) {
                    try { sessionStorage.removeItem(selectAllStorageKey); } catch (e) {}
                    window.location.reload();
                    return;
                }
                if (resDel.status === 403 || resDel.status === 422) {
                    const errJson = await resDel.json().catch(function () { return {}; });
                    if (typeof window.sembunyikanLoadingPindahHalaman === 'function') {
                        window.sembunyikanLoadingPindahHalaman();
                    }
                    if (typeof tampilkanToastPeringatan === 'function') {
                        tampilkanToastPeringatan(errJson.message || 'Gagal menghapus data aset.');
                    }
                    return;
                }
            } catch (err) {}
        }

        try {
            const delUrl = new URL(window.location.href);
            delUrl.searchParams.set('_bulk_delete_aset', String(Date.now()));
            if (selectAllAcrossPages) {
                delUrl.searchParams.set('select_all', '1');
                if (excludedBulkIds.size > 0) {
                    delUrl.searchParams.set('excluded_ids', Array.from(excludedBulkIds).join(','));
                } else {
                    delUrl.searchParams.delete('excluded_ids');
                }
                delUrl.searchParams.delete('ids');
            } else {
                delUrl.searchParams.delete('select_all');
                delUrl.searchParams.delete('excluded_ids');
                delUrl.searchParams.set('ids', ids.join(','));
            }

            const res = await fetch(delUrl.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Cache-Control': 'no-cache'
                }
            });

            if (res.ok) {
                try { sessionStorage.removeItem(selectAllStorageKey); } catch (e) {}
                window.location.reload();
                return;
            }
            const errJson = await res.json().catch(function () { return {}; });
            if (typeof window.sembunyikanLoadingPindahHalaman === 'function') {
                window.sembunyikanLoadingPindahHalaman();
            }
            if (typeof tampilkanToastPeringatan === 'function') {
                tampilkanToastPeringatan(errJson.message || 'Gagal menghapus data aset.');
            }
            return;
        } catch (err) {}

        const fallbackUrl = new URL(window.location.href);
        fallbackUrl.searchParams.set('_bulk_delete_aset', '1');
        if (selectAllAcrossPages) {
            fallbackUrl.searchParams.set('select_all', '1');
            if (excludedBulkIds.size > 0) {
                fallbackUrl.searchParams.set('excluded_ids', Array.from(excludedBulkIds).join(','));
            }
        } else {
            fallbackUrl.searchParams.set('ids', ids.join(','));
        }
        try { sessionStorage.removeItem(selectAllStorageKey); } catch (e) {}
        window.location.href = fallbackUrl.toString();
    };

    document.addEventListener('DOMContentLoaded', function () {
        try {
            const rawSaved = sessionStorage.getItem(selectAllStorageKey);
            if (rawSaved) {
                const parsed = JSON.parse(rawSaved);
                if (parsed && parsed.active && parsed.viaPagination) {
                    selectAllAcrossPages = true;
                    excludedBulkIds.clear();
                    if (Array.isArray(parsed.excluded)) {
                        parsed.excluded.forEach(function (id) { excludedBulkIds.add(String(id)); });
                    }
                    document.querySelectorAll('.check-item-aset').forEach(function (chk) {
                        chk.checked = !excludedBulkIds.has(String(chk.value));
                    });
                    window.perbaruiStatusChecklistAset();
                } else {
                    sessionStorage.removeItem(selectAllStorageKey);
                }
            }
        } catch (e) {}

        document.addEventListener('click', function (e) {
            const pagLink = e.target.closest('main .custom-pagination-wrap a');
            if (pagLink && selectAllAcrossPages) {
                simpanStatePilihSemua(true);
            }
        });
    });
})();
</script>
@endonce
