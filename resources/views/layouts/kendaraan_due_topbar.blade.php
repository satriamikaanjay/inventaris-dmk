@once
@php
    $__roleTopbarKend = \Illuminate\Support\Facades\Auth::check()
        ? \App\Support\RolePermission::normalizeRole(\Illuminate\Support\Facades\Auth::user()->role ?? '')
        : '';
    $__isMasterTopbarKend = ($__roleTopbarKend === 'master_admin');
    $__bolehLihatTopbarKend = $__isMasterTopbarKend || \App\Support\RolePermission::can($__roleTopbarKend, 'pembayaran_kendaraan', 'view');
    $__ringkasanKendDue = $__bolehLihatTopbarKend
        ? \App\Http\Controllers\PembayaranKendaraanController::hitungRingkasanJatuhTempo()
        : ['total_kendaraan_urgent' => 0, 'total_item_urgent' => 0, 'total_lewat' => 0, 'total_segera' => 0, 'contoh' => []];
    $__urlTargetKendDue = $__isMasterTopbarKend
        ? (\Illuminate\Support\Facades\Route::has('pembayaran_kendaraan.index') ? route('pembayaran_kendaraan.index', ['filter_urgent' => 1], false) : '/masteradmin/pembayaran-kendaraan?filter_urgent=1')
        : (\Illuminate\Support\Facades\Route::has('admin.pembayaran_kendaraan.index') ? route('admin.pembayaran_kendaraan.index', ['filter_urgent' => 1], false) : '/admin/pembayaran-kendaraan?filter_urgent=1');
@endphp
@if(\Illuminate\Support\Facades\Auth::check() && $__bolehLihatTopbarKend)
<style>
    :root {
        --kend-promo-bar-h: 0px;
    }

    body.has-kendaraan-promo-bar {
        --kend-promo-bar-h: 38px;
        padding-top: 38px !important;
    }

    body.has-kendaraan-promo-bar sidebar {
        top: 38px !important;
        height: calc(100vh - 38px) !important;
    }

    .kendaraan-due-topbar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        width: 100%;
        min-height: 38px;
        z-index: 10050;
        display: none;
        align-items: center;
        justify-content: center;
        background-color: #dc2626;
        border-bottom: 1px solid #991b1b;
        color: #ffffff;
        padding: 6px 44px 6px 16px;
        font-family: 'Inter', sans-serif;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.35;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
    }

    .kendaraan-due-topbar.is-visible {
        display: flex;
    }

    .kendaraan-due-pill {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
    }

    .kendaraan-due-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 9px;
        color: #ffffff;
        text-decoration: none;
        cursor: pointer;
        min-width: 0;
        text-align: center;
    }

    .kendaraan-due-link:hover .kendaraan-due-text {
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .kendaraan-due-link:hover .kendaraan-due-cta {
        background: #ffffff;
        color: #b91c1c;
    }

    .kendaraan-due-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #fef08a;
        box-shadow: 0 0 0 3px rgba(254, 240, 138, 0.28);
        flex-shrink: 0;
        animation: pulseKendDueDot 1.3s ease-in-out infinite;
    }

    @keyframes pulseKendDueDot {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.25); opacity: 0.65; }
    }

    .kendaraan-due-text {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 860px;
    }

    .kendaraan-due-cta {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 10px;
        border-radius: 4px;
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .kendaraan-due-close {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: 24px;
        height: 24px;
        border-radius: 4px;
        border: none;
        background: transparent;
        color: #ffffff;
        font-size: 18px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background 0.15s ease;
    }

    .kendaraan-due-close:hover {
        background: rgba(255, 255, 255, 0.22);
    }

    @media (max-width: 968px) {
        .kendaraan-due-topbar {
            padding: 7px 38px 7px 12px;
        }
        .kendaraan-due-text {
            white-space: normal;
            max-width: none;
            font-size: 11.5px;
        }
    }

    @media print {
        .kendaraan-due-topbar {
            display: none !important;
        }
        body.has-kendaraan-promo-bar {
            padding-top: 0 !important;
        }
    }
</style>

<div id="kendaraan-due-topbar-wrap" class="kendaraan-due-topbar" role="status" aria-live="polite">
    <div class="kendaraan-due-pill">
        <a id="kendaraan-due-topbar-link" href="{{ $__urlTargetKendDue }}" class="kendaraan-due-link" title="Klik untuk melihat daftar kendaraan yang mendekati / lewat jatuh tempo">
            <span class="kendaraan-due-dot"></span>
            <span id="kendaraan-due-topbar-text" class="kendaraan-due-text"></span>
            <span class="kendaraan-due-cta">Lihat &rarr;</span>
        </a>
        <button type="button"
                id="btn-tutup-kendaraan-due-topbar"
                class="kendaraan-due-close"
                title="Tutup sementara (akan muncul lagi saat membuka web kembali)"
                aria-label="Tutup notifikasi">&times;</button>
    </div>
</div>

<input type="hidden" id="json-kendaraan-due-awal" value="{{ json_encode($__ringkasanKendDue) }}">

<script>
(function () {
    if (window.__kendaraanDueTopbarInit) return;
    window.__kendaraanDueTopbarInit = true;

    const DISMISS_KEY = 'dmk_kendaraan_due_topbar_dismissed_v1';
    let ringkasanTerakhir = null;

    function apakahSudahDisilangSesiIni() {
        try {
            return sessionStorage.getItem(DISMISS_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function bangunTeksNotif(data) {
        const jmlKend = Number(data && data.total_kendaraan_urgent || 0);
        const jmlItem = Number(data && data.total_item_urgent || 0);
        const contoh = Array.isArray(data && data.contoh) ? data.contoh : [];

        let teks = jmlKend + ' kendaraan (' + jmlItem + ' jadwal Pajak/KIR) mendekati atau lewat jatuh tempo';
        if (contoh.length > 0) {
            const first = contoh[0];
            teks += ' — ' + (first.kode_aset || '') + ' (' + (first.jenis_label || 'Pajak/KIR') + ': ' + (first.status_lbl || '') + ')';
        }
        return teks;
    }

    window.perbaruiTopbarKendaraanDue = function (data) {
        if (!data || typeof data !== 'object') return;
        ringkasanTerakhir = data;

        const wrap = document.getElementById('kendaraan-due-topbar-wrap');
        const textEl = document.getElementById('kendaraan-due-topbar-text');
        if (!wrap || !textEl) return;

        const totalUrgent = Number(data.total_kendaraan_urgent || 0);
        if (totalUrgent <= 0 || apakahSudahDisilangSesiIni()) {
            wrap.classList.remove('is-visible');
            document.body.classList.remove('has-kendaraan-promo-bar');
            return;
        }

        textEl.textContent = bangunTeksNotif(data);
        wrap.classList.add('is-visible');
        document.body.classList.add('has-kendaraan-promo-bar');
    };

    document.addEventListener('DOMContentLoaded', function () {
        const btnClose = document.getElementById('btn-tutup-kendaraan-due-topbar');
        if (btnClose) {
            btnClose.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                try {
                    sessionStorage.setItem(DISMISS_KEY, '1');
                } catch (err) {}
                const wrap = document.getElementById('kendaraan-due-topbar-wrap');
                if (wrap) wrap.classList.remove('is-visible');
                document.body.classList.remove('has-kendaraan-promo-bar');
            });
        }

        // Saat logout, reset status silang agar saat login / buka web lagi notifikasi langsung muncul
        document.querySelectorAll('form[action*="logout"]').forEach(function (f) {
            f.addEventListener('submit', function () {
                try {
                    sessionStorage.removeItem(DISMISS_KEY);
                } catch (err) {}
            });
        });

        try {
            const rawInit = document.getElementById('json-kendaraan-due-awal')?.value || '{}';
            const parsedInit = JSON.parse(rawInit);
            window.perbaruiTopbarKendaraanDue(parsedInit);
        } catch (e) {}
    });
})();
</script>
@endif
@endonce
