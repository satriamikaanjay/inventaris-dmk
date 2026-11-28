<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembayaran Kendaraan - Sistem {{ $isMasterAdmin ? 'Master Admin' : 'Admin' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Coda+Caption:wght@800&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />

    <style>
        :root {
            --primary-color: #1a4f91;
            --secondary-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --bg-light: #f8fafc;
            --text-color: #0f172a;
            --text-muted: rgba(0, 0, 0, 0.5);
            --border-color: rgba(0, 0, 0, 0.12);
            --sidebar-width: 270px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-color);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }

        main {
            margin-left: var(--sidebar-width);
            padding: calc(var(--pk-navbar-height, 74px) + 20px) 30px 28px;
            width: calc(100% - var(--sidebar-width));
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .pk-fixed-navbar {
            position: fixed;
            top: var(--kend-promo-bar-h, 0px);
            left: var(--sidebar-width);
            right: 0;
            z-index: 95;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
            padding: 12px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .pk-navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .pk-navbar-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--primary-color);
            white-space: nowrap;
        }

        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 14px 20px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .header-title p {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
            line-height: 1.5;
        }

        .live-indicator-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 11px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .live-indicator-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            animation: pulseLive 1.4s infinite;
        }

        @keyframes pulseLive {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.45; }
        }

        .subnav-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-subtab {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 14px;
            border-radius: 10px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #1e293b;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
            text-align: left;
            white-space: nowrap;
        }

        .btn-subtab:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: translateY(-1px);
        }

        .btn-subtab.active {
            background: var(--primary-color);
            color: #ffffff;
            border-color: var(--primary-color);
            box-shadow: 0 6px 16px rgba(26, 79, 145, 0.22);
        }

        .subtab-left {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .subtab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 26px;
            height: 22px;
            padding: 0 8px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 800;
            background: #f1f5f9;
            color: #475569;
            flex-shrink: 0;
        }

        .btn-subtab.active .subtab-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .subpage-panel {
            display: none;
            flex-direction: column;
            gap: 16px;
            animation: fadeInPanel 0.18s ease;
        }

        .subpage-panel.active {
            display: flex;
        }

        @keyframes fadeInPanel {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-toast {
            padding: 12px 16px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-left: 4px solid #10b981;
            color: #065f46;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .kpi-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 13px;
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .kpi-label {
            font-size: 11.5px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.35px;
        }

        .kpi-value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
        }

        .kpi-sub {
            font-size: 11.5px;
            color: #64748b;
            font-weight: 500;
        }

        .toolbar-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .search-box {
            flex: 1 1 250px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 8px 12px;
        }

        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 13px;
            font-family: inherit;
            color: #0f172a;
        }

        .filter-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-select {
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            outline: none;
            cursor: pointer;
        }

        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .btn-export:hover {
            transform: translateY(-1px);
            opacity: 0.92;
        }

        .btn-export-excel {
            background: #059669;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(5, 150, 105, 0.25);
        }

        .btn-export-pdf {
            background: #dc2626;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(220, 38, 38, 0.25);
        }

        .kendaraan-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .kendaraan-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid var(--primary-color);
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .kendaraan-card:hover {
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
        }

        .kendaraan-card.is-dirty {
            border-top-color: #f59e0b;
            box-shadow: 0 6px 18px rgba(245, 158, 11, 0.12);
        }

        .kendaraan-card.has-alert-merah {
            border-color: #fca5a5;
            border-top-color: #dc2626;
            box-shadow: 0 6px 18px rgba(220, 38, 38, 0.12);
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah {
            background: #fef2f2 !important;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah td {
            border-top-color: #fca5a5;
            border-bottom-color: #fca5a5;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah td:first-child {
            border-left: 4px solid #dc2626;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah td:last-child {
            border-right-color: #fca5a5;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah .jenis-bayar-title {
            color: #991b1b;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah .jenis-bayar-sub {
            color: #b91c1c;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah .input-tgl-bayar {
            border-color: #f87171;
            background: #fff5f5;
            color: #7f1d1d;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah .input-tgl-bayar:focus {
            border-color: #dc2626;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah .next-date-fmt {
            color: #b91c1c;
            font-weight: 800;
        }

        .jadwal-table tbody tr.row-jatuh-tempo-merah .due-badge {
            background: #dc2626;
            color: #ffffff;
        }

        .data-table tbody tr.row-laporan-merah {
            background: #fef2f2 !important;
        }

        .data-table tbody tr.row-laporan-merah:hover {
            background: #fee2e2 !important;
        }

        .data-table tbody tr.row-laporan-merah td {
            border-bottom-color: #fecaca;
            color: #7f1d1d;
        }

        .data-table tbody tr.row-laporan-merah td:first-child {
            border-left: 4px solid #dc2626;
            color: #b91c1c;
        }

        .kendaraan-card-header {
            padding: 16px 18px 14px;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .kendaraan-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }

        .kode-aset-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.2px;
        }

        .cabang-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
        }

        .kendaraan-nama {
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
        }

        .kendaraan-card-body {
            padding: 14px 16px;
            flex: 1;
        }

        .jadwal-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        .jadwal-table thead th {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            color: #475569;
            padding: 0 6px 6px;
            text-align: left;
            border-bottom: 1.5px solid #e2e8f0;
        }

        .jadwal-table tbody tr {
            background: #f8fafc;
        }

        .jadwal-table tbody td {
            padding: 9px 6px;
            vertical-align: middle;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        .jadwal-table tbody td:first-child {
            border-left: 1px solid #e2e8f0;
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
            width: 28%;
            padding-left: 10px;
        }

        .jadwal-table tbody td:nth-child(2) {
            width: 35%;
        }

        .jadwal-table tbody td:last-child {
            border-right: 1px solid #e2e8f0;
            border-top-right-radius: 10px;
            border-bottom-right-radius: 10px;
            width: 37%;
            padding-right: 10px;
        }

        .jenis-bayar-title {
            font-size: 12.5px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
        }

        .jenis-bayar-sub {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-top: 2px;
        }

        .date-input-wrap {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .input-tgl-bayar {
            width: 100%;
            min-width: 0;
            padding: 6px 7px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input-tgl-bayar:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 79, 145, 0.12);
        }

        .input-tgl-bayar.is-next-input {
            border-color: #93c5fd;
            background: #f0f9ff;
            color: #0f172a;
        }

        .input-tgl-bayar.is-next-input:focus {
            border-color: #2563eb;
            background: #ffffff;
        }

        .input-tgl-bayar:disabled {
            background: #f1f5f9;
            color: #64748b;
            cursor: not-allowed;
        }

        .btn-clear-tgl {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }

        .btn-clear-tgl:hover {
            background: #fee2e2;
            border-color: #fecaca;
            color: #dc2626;
        }

        .next-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 5px;
            margin-top: 5px;
            flex-wrap: wrap;
        }

        .next-date-fmt {
            font-size: 11px;
            font-weight: 700;
            color: #1e293b;
        }

        .next-date-fmt.is-empty {
            color: #94a3b8;
            font-weight: 500;
            font-style: italic;
        }

        .due-badge {
            display: inline-flex;
            align-items: center;
            width: fit-content;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
        }

        .due-kosong {
            background: #f1f5f9;
            color: #64748b;
        }

        .due-aman {
            background: #d1fae5;
            color: #047857;
        }

        .due-segera {
            background: #fef3c7;
            color: #b45309;
        }

        .due-lewat {
            background: #fee2e2;
            color: #dc2626;
        }

        .kendaraan-card-footer {
            padding: 12px 18px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .card-feedback {
            font-size: 11.5px;
            font-weight: 600;
            color: #64748b;
        }

        .card-feedback.is-dirty {
            color: #b45309;
        }

        .card-feedback.is-success {
            color: #047857;
        }

        .card-feedback.is-error {
            color: #dc2626;
        }

        .btn-simpan-kartu {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 9px;
            border: none;
            background: var(--primary-color);
            color: #ffffff;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-simpan-kartu:hover:not(:disabled) {
            opacity: 0.92;
            transform: translateY(-1px);
        }

        .btn-simpan-kartu.is-dirty {
            background: #059669;
            box-shadow: 0 3px 10px rgba(5, 150, 105, 0.25);
        }

        .btn-simpan-kartu:disabled {
            background: #cbd5e1;
            color: #64748b;
            box-shadow: none;
            opacity: 0.85;
            cursor: not-allowed;
            transform: none;
        }

        .section-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-top: 4px solid var(--primary-color);
            border-radius: 16px;
            padding: 20px 22px;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .section-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .section-card-head h2 {
            font-size: 17.5px;
            font-weight: 800;
            color: var(--primary-color);
        }

        .section-card-head p {
            font-size: 12.5px;
            color: #64748b;
            margin-top: 3px;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .data-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            padding: 12px 13px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .data-table td {
            padding: 12px 13px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12.5px;
            color: #1e293b;
            vertical-align: top;
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .role-pill {
            display: inline-flex;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            margin-top: 3px;
        }

        .role-pill.is-master {
            background: #fef3c7;
            color: #92400e;
            border-color: #fde68a;
        }

        .empty-state-box {
            grid-column: 1 / -1;
            background: #ffffff;
            border: 1.5px dashed #cbd5e1;
            border-radius: 16px;
            padding: 46px 24px;
            text-align: center;
            color: #64748b;
        }

        .empty-state-box h3 {
            font-size: 16px;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .empty-state-box p {
            font-size: 13px;
            line-height: 1.5;
        }

        @media (max-width: 1240px) {
            .kendaraan-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 968px) {
            .pk-fixed-navbar {
                padding: 10px 18px;
            }
            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .pk-fixed-navbar {
                top: 48px;
                left: 0;
                padding: 10px 14px;
            }
            main {
                margin-left: 0;
                width: 100%;
                padding: calc(48px + var(--pk-navbar-height, 92px) + 14px) 16px 24px;
            }
            .kendaraan-due-topbar {
                top: calc(48px + var(--pk-navbar-height, 92px) + 8px) !important;
            }
            .subnav-tabs {
                width: 100%;
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: 2px;
            }
            .btn-subtab {
                padding: 7px 11px;
                font-size: 12px;
                flex-shrink: 0;
            }
        }

        @media (max-width: 640px) {
            .jadwal-table thead {
                display: none;
            }
            .jadwal-table tbody tr {
                display: flex;
                flex-direction: column;
                gap: 6px;
                padding: 10px 12px;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                margin-bottom: 8px;
            }
            .jadwal-table tbody td,
            .jadwal-table tbody td:first-child,
            .jadwal-table tbody td:nth-child(2),
            .jadwal-table tbody td:last-child {
                border: none;
                padding: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>

    @if($isMasterAdmin)
        @include('layouts.mastersidebar')
    @else
        @include('layouts.adminsidebar')
    @endif

    <header class="pk-fixed-navbar" id="pk-fixed-navbar">
        <div class="pk-navbar-brand">
            <h1 class="pk-navbar-title">Pembayaran Kendaraan</h1>
            <div class="live-indicator-pill">
                <span class="live-indicator-dot"></span>
                <span>Real-Time</span>
            </div>
        </div>

        <nav class="subnav-tabs" aria-label="Menu Halaman Pembayaran Kendaraan">
            <button type="button" class="btn-subtab active" data-subtab="jadwal" onclick="bukaSubTabKendaraan('jadwal')">
                <span class="subtab-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.5 16c-.83 0-1.5-.67-1.5-1.5S5.67 13 6.5 13s1.5.67 1.5 1.5S7.33 16 6.5 16zm11 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zM5 11l1.5-4.5h11L19 11H5z"/></svg>
                    <span>Jadwal Pembayaran</span>
                </span>
                <span class="subtab-badge" id="badge-subtab-jadwal">0</span>
            </button>
            <button type="button" class="btn-subtab" data-subtab="riwayat" onclick="bukaSubTabKendaraan('riwayat')">
                <span class="subtab-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/></svg>
                    <span>Riwayat Pembayaran</span>
                </span>
                <span class="subtab-badge" id="badge-subtab-riwayat">0</span>
            </button>
            <button type="button" class="btn-subtab" data-subtab="laporan" onclick="bukaSubTabKendaraan('laporan')">
                <span class="subtab-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/></svg>
                    <span>Laporan &amp; Ekspor PDF/Excel</span>
                </span>
                <span class="subtab-badge" id="badge-subtab-laporan">0</span>
            </button>
        </nav>
    </header>

    <main>
        <div class="main-header">
            <div class="header-title">
                <p>Kelola jadwal <strong>Pajak per tahun</strong> (+1 tahun), <strong>Pajak per 5 tahun</strong> (+5 tahun), dan <strong>KIR</strong> (+6 bulan). Saat <strong>Pembayaran Terakhir</strong> diisi, <strong>Pembayaran Selanjutnya</strong> otomatis ter-generate namun tetap dapat diedit manual, dan setiap penyimpanan otomatis tercatat di <strong>Riwayat</strong> serta siap diekspor pada <strong>Laporan</strong>.</p>
            </div>
        </div>

        <div id="toast-pembayaran-kendaraan" class="alert-toast" style="display: none;">
            <span id="teks-toast-kendaraan"></span>
            <button type="button" onclick="this.parentElement.style.display='none'" style="background:none;border:none;font-size:16px;font-weight:800;color:#065f46;cursor:pointer;">&times;</button>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card" style="border-left: 4px solid #1a4f91;">
                <span class="kpi-label">Total Aset Kendaraan</span>
                <span class="kpi-value" id="kpi-total-kendaraan">0</span>
                <span class="kpi-sub">Semua unit kategori kendaraan</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #10b981;">
                <span class="kpi-label">Sudah Terjadwal</span>
                <span class="kpi-value" id="kpi-sudah-diisi" style="color: #059669;">0</span>
                <span class="kpi-sub">Minimal 1 jadwal pajak / KIR terisi</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #f59e0b;">
                <span class="kpi-label">Mendekati Jatuh Tempo</span>
                <span class="kpi-value" id="kpi-segera" style="color: #d97706;">0</span>
                <span class="kpi-sub">Jatuh tempo dalam ≤ 30 hari</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #ef4444;">
                <span class="kpi-label">Lewat Jatuh Tempo</span>
                <span class="kpi-value" id="kpi-lewat" style="color: #dc2626;">0</span>
                <span class="kpi-sub">Perlu segera diperpanjang</span>
            </div>
        </div>

        <!-- TAB 1: JADWAL KENDARAAN (CARDS) -->
        <div id="panel-subtab-jadwal" class="subpage-panel active">
            <div class="toolbar-card">
                <div class="search-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" id="input-cari-kendaraan" placeholder="Cari kode aset, nama kendaraan, merk, atau cabang..." oninput="renderKartuKendaraan()">
                </div>
                <div class="filter-group">
                    <select id="filter-cabang-kendaraan" class="filter-select" onchange="renderKartuKendaraan()">
                        <option value="Semua">Semua Cabang</option>
                        @foreach($cabangs as $cab)
                            <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                        @endforeach
                    </select>
                    <select id="filter-status-kendaraan" class="filter-select" onchange="renderKartuKendaraan()">
                        <option value="Semua">Semua Status</option>
                        <option value="urgent">Perlu Perhatian (≤ 30 Hari &amp; Lewat)</option>
                        <option value="terisi">Sudah Diisi</option>
                        <option value="kosong">Belum Diisi</option>
                        <option value="segera">Mendekati Jatuh Tempo (≤ 30 Hari)</option>
                        <option value="lewat">Lewat Jatuh Tempo</option>
                    </select>
                </div>
            </div>

            <section class="kendaraan-grid" id="grid-pembayaran-kendaraan">
            </section>
        </div>

        <!-- TAB 2: RIWAYAT PEMBAYARAN KENDARAAN -->
        <div id="panel-subtab-riwayat" class="subpage-panel">
            <section class="section-card">
                <div class="section-card-head">
                    <div>
                        <h2>Riwayat Penyimpanan Pembayaran Kendaraan</h2>
                        <p>Setiap kali Admin atau Master Admin menyimpan jadwal Pajak per tahun, Pajak per 5 tahun, atau KIR, catatan riwayat langsung muncul di sini secara real-time tanpa refresh.</p>
                    </div>
                </div>

                <div class="toolbar-card" style="padding: 10px 12px; box-shadow: none;">
                    <div class="search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="text" id="input-cari-riwayat" placeholder="Cari kode aset, nama kendaraan, cabang, atau nama petugas..." oninput="renderTabelRiwayat()">
                    </div>
                    <div class="filter-group">
                        <select id="filter-cabang-riwayat" class="filter-select" onchange="renderTabelRiwayat()">
                            <option value="Semua">Semua Cabang</option>
                            @foreach($cabangs as $cab)
                                <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>WAKTU SIMPAN</th>
                                <th>KODE &amp; NAMA KENDARAAN</th>
                                <th>PAJAK PER TAHUN</th>
                                <th>PAJAK PER 5 TAHUN</th>
                                <th>KIR</th>
                                <th>DISIMPAN OLEH</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-riwayat-kendaraan">
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- TAB 3: LAPORAN & EKSPOR PDF / EXCEL -->
        <div id="panel-subtab-laporan" class="subpage-panel">
            <section class="section-card">
                <div class="section-card-head">
                    <div>
                        <h2>Laporan Pembayaran Kendaraan</h2>
                        <p>Rekapitulasi lengkap jadwal Pajak Tahunan, Pajak 5 Tahunan, dan KIR seluruh kendaraan. Filter data sesuai kebutuhan lalu ekspor ke Excel (.xlsx) atau cetak PDF.</p>
                    </div>
                    <div id="wrap-tombol-ekspor-kendaraan" class="filter-group" style="{{ $bolehEkspor ? '' : 'display:none;' }}">
                        <a id="link-export-excel-kendaraan" href="{{ $exportExcelUrl }}" data-no-loader="1" download class="btn-export btn-export-excel">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            <span>Ekspor Excel (.xlsx)</span>
                        </a>
                        <a id="link-export-pdf-kendaraan" href="{{ $exportPdfUrl }}" target="_blank" class="btn-export btn-export-pdf">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            <span>Cetak / Ekspor PDF</span>
                        </a>
                    </div>
                </div>

                <div class="toolbar-card" style="padding: 10px 12px; box-shadow: none;">
                    <div class="search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="text" id="input-cari-laporan" placeholder="Cari kode aset, nama kendaraan, merk, atau cabang..." oninput="renderTabelLaporan()">
                    </div>
                    <div class="filter-group">
                        <select id="filter-cabang-laporan" class="filter-select" onchange="renderTabelLaporan()">
                            <option value="Semua">Semua Cabang</option>
                            @foreach($cabangs as $cab)
                                <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                            @endforeach
                        </select>
                        <select id="filter-status-laporan" class="filter-select" onchange="renderTabelLaporan()">
                            <option value="Semua">Semua Status</option>
                            <option value="urgent">Perlu Perhatian (≤ 30 Hari &amp; Lewat)</option>
                            <option value="terisi">Sudah Diisi</option>
                            <option value="kosong">Belum Diisi</option>
                            <option value="segera">Mendekati Jatuh Tempo (≤ 30 Hari)</option>
                            <option value="lewat">Lewat Jatuh Tempo</option>
                        </select>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 46px; text-align: center;">NO</th>
                                <th>KODE ASET</th>
                                <th>NAMA KENDARAAN</th>
                                <th>CABANG</th>
                                <th>PAJAK PER TAHUN</th>
                                <th>PAJAK PER 5 TAHUN</th>
                                <th>KIR</th>
                                <th>DIPERBARUI</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-laporan-kendaraan">
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <input type="hidden" id="json-data-kendaraan" value="{{ json_encode($items) }}">
    <input type="hidden" id="json-riwayat-kendaraan" value="{{ json_encode($riwayat) }}">
    <input type="hidden" id="json-poll-url-kendaraan" value="{{ json_encode($pollUrl) }}">
    <input type="hidden" id="json-export-excel-url" value="{{ json_encode($exportExcelUrl) }}">
    <input type="hidden" id="json-export-pdf-url" value="{{ json_encode($exportPdfUrl) }}">
    <input type="hidden" id="json-boleh-edit-kendaraan" value="{{ json_encode($bolehEdit) }}">
    <input type="hidden" id="json-boleh-ekspor-kendaraan" value="{{ json_encode($bolehEkspor) }}">

    <script>
        const BULAN_INDO_JS = [
            '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        const CSRF_TOKEN_KENDARAAN = (document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute('content')) || '';
        const POLL_URL_KENDARAAN = JSON.parse(document.getElementById('json-poll-url-kendaraan').value || '""');
        const BASE_EXPORT_EXCEL_URL = JSON.parse(document.getElementById('json-export-excel-url').value || '""');
        const BASE_EXPORT_PDF_URL = JSON.parse(document.getElementById('json-export-pdf-url').value || '""');
        let bolehEditKendaraan = JSON.parse(document.getElementById('json-boleh-edit-kendaraan').value || 'true');
        let bolehEksporKendaraan = JSON.parse(document.getElementById('json-boleh-ekspor-kendaraan').value || 'true');

        let daftarKendaraanGlobal = [];
        try {
            daftarKendaraanGlobal = JSON.parse(document.getElementById('json-data-kendaraan').value || '[]') || [];
        } catch (e) {
            daftarKendaraanGlobal = [];
        }

        let daftarRiwayatGlobal = [];
        try {
            daftarRiwayatGlobal = JSON.parse(document.getElementById('json-riwayat-kendaraan').value || '[]') || [];
        } catch (e) {
            daftarRiwayatGlobal = [];
        }

        // Menyimpan aset_id yang sedang diubah oleh user agar polling tidak menimpa input sebelum disimpan
        const dirtyCardIds = new Set();

        function escHtml(str) {
            return String(str === null || str === undefined ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/\x3c/g, '&lt;')
                .replace(/\x3e/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function tambahBulanNoOverflow(ymdStr, jumlahBulan) {
            if (!ymdStr || !/^\d{4}-\d{2}-\d{2}$/.test(ymdStr)) return '';
            const parts = ymdStr.split('-').map(Number);
            const tahunAwal = parts[0];
            const bulanAwalIdx = parts[1] - 1;
            const hariAwal = parts[2];

            const totalBulan = (tahunAwal * 12) + bulanAwalIdx + jumlahBulan;
            const tahunBaru = Math.floor(totalBulan / 12);
            const bulanBaruIdx = totalBulan % 12;
            const hariMaks = new Date(tahunBaru, bulanBaruIdx + 1, 0).getDate();
            const hariBaru = Math.min(hariAwal, hariMaks);

            const mm = String(bulanBaruIdx + 1).padStart(2, '0');
            const dd = String(hariBaru).padStart(2, '0');
            return tahunBaru + '-' + mm + '-' + dd;
        }

        function hitungTanggalSelanjutnyaJs(ymdStr, jenis) {
            if (!ymdStr) return '';
            if (jenis === 'pajak_tahunan') return tambahBulanNoOverflow(ymdStr, 12);
            if (jenis === 'pajak_5_tahunan') return tambahBulanNoOverflow(ymdStr, 60);
            if (jenis === 'kir') return tambahBulanNoOverflow(ymdStr, 6);
            return '';
        }

        function formatTanggalIndoJs(ymdStr) {
            if (!ymdStr || !/^\d{4}-\d{2}-\d{2}$/.test(ymdStr)) return 'Belum diisi';
            const parts = ymdStr.split('-').map(Number);
            const bulanNama = BULAN_INDO_JS[parts[1]] || String(parts[1]).padStart(2, '0');
            return String(parts[2]).padStart(2, '0') + ' ' + bulanNama + ' ' + parts[0];
        }

        function hitungStatusJatuhTempoJs(ymdStr) {
            if (!ymdStr || !/^\d{4}-\d{2}-\d{2}$/.test(ymdStr)) {
                return { kode: 'kosong', label: 'Belum Diisi' };
            }
            const parts = ymdStr.split('-').map(Number);
            const target = new Date(parts[0], parts[1] - 1, parts[2]);
            const now = new Date();
            const hariIni = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const diffHari = Math.round((target.getTime() - hariIni.getTime()) / 86400000);

            if (diffHari < 0) {
                return { kode: 'lewat', label: 'Lewat ' + Math.abs(diffHari) + ' hari' };
            }
            if (diffHari === 0) {
                return { kode: 'lewat', label: 'Jatuh Tempo Hari Ini' };
            }
            if (diffHari <= 30) {
                return { kode: 'segera', label: diffHari + ' hari lagi' };
            }
            return { kode: 'aman', label: 'Aktif' };
        }

        function perbaruiKpiDanBadgeTab() {
            let total = daftarKendaraanGlobal.length;
            let sudahDiisi = 0;
            let segera = 0;
            let lewat = 0;

            daftarKendaraanGlobal.forEach(function (it) {
                if (it.ada_isi || it.pajak_tahunan_terakhir || it.pajak_tahunan_selanjutnya || it.pajak_5_tahunan_terakhir || it.pajak_5_tahunan_selanjutnya || it.kir_terakhir || it.kir_selanjutnya) {
                    sudahDiisi++;
                }
                if (it.status_ringkas === 'lewat') {
                    lewat++;
                } else if (it.status_ringkas === 'segera') {
                    segera++;
                }
            });

            const elTotal = document.getElementById('kpi-total-kendaraan');
            const elIsi = document.getElementById('kpi-sudah-diisi');
            const elSegera = document.getElementById('kpi-segera');
            const elLewat = document.getElementById('kpi-lewat');
            if (elTotal) elTotal.textContent = String(total);
            if (elIsi) elIsi.textContent = String(sudahDiisi);
            if (elSegera) elSegera.textContent = String(segera);
            if (elLewat) elLewat.textContent = String(lewat);

            const bJadwal = document.getElementById('badge-subtab-jadwal');
            const bRiwayat = document.getElementById('badge-subtab-riwayat');
            const bLaporan = document.getElementById('badge-subtab-laporan');
            if (bJadwal) bJadwal.textContent = String(total);
            if (bRiwayat) bRiwayat.textContent = String(daftarRiwayatGlobal.length);
            if (bLaporan) bLaporan.textContent = String(total);

            const wrapEkspor = document.getElementById('wrap-tombol-ekspor-kendaraan');
            if (wrapEkspor) {
                wrapEkspor.style.display = bolehEksporKendaraan ? 'flex' : 'none';
            }
        }

        function apakahKartuAdaPerubahan(asetId) {
            const item = daftarKendaraanGlobal.find(function (x) { return String(x.aset_id) === String(asetId); });
            if (!item) return false;

            const vP1Last = (document.getElementById('tgl-last-pajak_tahunan-' + asetId)?.value || '').trim();
            const vP1Next = (document.getElementById('tgl-next-pajak_tahunan-' + asetId)?.value || '').trim();
            const vP5Last = (document.getElementById('tgl-last-pajak_5_tahunan-' + asetId)?.value || '').trim();
            const vP5Next = (document.getElementById('tgl-next-pajak_5_tahunan-' + asetId)?.value || '').trim();
            const vKirLast = (document.getElementById('tgl-last-kir-' + asetId)?.value || '').trim();
            const vKirNext = (document.getElementById('tgl-next-kir-' + asetId)?.value || '').trim();

            return (
                vP1Last !== String(item.pajak_tahunan_terakhir || '') ||
                vP1Next !== String(item.pajak_tahunan_selanjutnya || '') ||
                vP5Last !== String(item.pajak_5_tahunan_terakhir || '') ||
                vP5Next !== String(item.pajak_5_tahunan_selanjutnya || '') ||
                vKirLast !== String(item.kir_terakhir || '') ||
                vKirNext !== String(item.kir_selanjutnya || '')
            );
        }

        function tandaiKartuDirty(asetId) {
            const adaPerubahan = apakahKartuAdaPerubahan(asetId);
            const item = daftarKendaraanGlobal.find(function (x) { return String(x.aset_id) === String(asetId); });
            const kartu = document.getElementById('kartu-kendaraan-' + asetId);
            const btnSimpan = document.getElementById('btn-simpan-kartu-' + asetId);
            const fbEl = document.getElementById('feedback-kartu-' + asetId);

            if (adaPerubahan) {
                dirtyCardIds.add(String(asetId));
                if (kartu) kartu.classList.add('is-dirty');
                if (btnSimpan) {
                    btnSimpan.disabled = false;
                    btnSimpan.classList.add('is-dirty');
                    btnSimpan.title = 'Klik untuk menyimpan perubahan jadwal';
                }
                if (fbEl) {
                    fbEl.className = 'card-feedback is-dirty';
                    fbEl.textContent = 'Perubahan belum disimpan — klik Simpan Jadwal';
                }
            } else {
                dirtyCardIds.delete(String(asetId));
                if (kartu) kartu.classList.remove('is-dirty');
                if (btnSimpan) {
                    btnSimpan.disabled = true;
                    btnSimpan.classList.remove('is-dirty');
                    btnSimpan.title = 'Ubah tanggal terlebih dahulu untuk menyimpan jadwal';
                }
                if (fbEl) {
                    fbEl.className = 'card-feedback';
                    fbEl.textContent = (item && item.updated_at)
                        ? ('Terakhir diperbarui: ' + item.updated_at)
                        : 'Belum ada jadwal tersimpan (opsional)';
                }
            }
        }

        function perbaruiInfoTampilanNext(asetId, jenisKey, nextYmd) {
            const fmtEl = document.getElementById('next-fmt-' + jenisKey + '-' + asetId);
            const badgeEl = document.getElementById('next-badge-' + jenisKey + '-' + asetId);
            const rowEl = document.getElementById('row-jadwal-' + jenisKey + '-' + asetId);
            const nextFmt = formatTanggalIndoJs(nextYmd);
            const statusInfo = hitungStatusJatuhTempoJs(nextYmd);
            const isMerah = (statusInfo.kode === 'segera' || statusInfo.kode === 'lewat');
            if (fmtEl) {
                fmtEl.textContent = nextFmt;
                fmtEl.classList.toggle('is-empty', !nextYmd);
            }
            if (badgeEl) {
                badgeEl.textContent = statusInfo.label;
                badgeEl.className = 'due-badge due-' + statusInfo.kode;
            }
            if (rowEl) {
                rowEl.classList.toggle('row-jatuh-tempo-merah', isMerah);
            }
            const kartu = document.getElementById('kartu-kendaraan-' + asetId);
            if (kartu) {
                const adaBarisMerah = !!kartu.querySelector('tr.row-jatuh-tempo-merah');
                kartu.classList.toggle('has-alert-merah', adaBarisMerah);
            }
        }

        function buatBarisJadwalHtml(asetId, jenisKey, judul, periodeKet, valTerakhir, valSelanjutnya) {
            const nextYmd = valSelanjutnya || '';
            const nextFmt = formatTanggalIndoJs(nextYmd);
            const statusInfo = hitungStatusJatuhTempoJs(nextYmd);
            const isEmptyNext = !nextYmd;
            const isMerah = (statusInfo.kode === 'segera' || statusInfo.kode === 'lewat');
            const disabledAttr = bolehEditKendaraan ? '' : ' disabled';

            const btnClearLast = bolehEditKendaraan
                ? '\x3cbutton type="button" class="btn-clear-tgl" title="Kosongkan pembayaran terakhir & selanjutnya" onclick="kosongkanTanggalTerakhir(' + asetId + ', \'' + jenisKey + '\')"\x3e&times;\x3c/button\x3e'
                : '';
            const btnClearNext = bolehEditKendaraan
                ? '\x3cbutton type="button" class="btn-clear-tgl" title="Kosongkan pembayaran selanjutnya" onclick="kosongkanTanggalSelanjutnya(' + asetId + ', \'' + jenisKey + '\')"\x3e&times;\x3c/button\x3e'
                : '';

            return (
                '\x3ctr id="row-jadwal-' + jenisKey + '-' + asetId + '" class="' + (isMerah ? 'row-jatuh-tempo-merah' : '') + '"\x3e' +
                    '\x3ctd\x3e' +
                        '\x3cdiv class="jenis-bayar-title"\x3e' + escHtml(judul) + '\x3c/div\x3e' +
                        '\x3cdiv class="jenis-bayar-sub"\x3e' + escHtml(periodeKet) + '\x3c/div\x3e' +
                    '\x3c/td\x3e' +
                    '\x3ctd\x3e' +
                        '\x3cdiv class="date-input-wrap"\x3e' +
                            '\x3cinput type="date" class="input-tgl-bayar" id="tgl-last-' + jenisKey + '-' + asetId + '" data-aset-id="' + asetId + '" data-jenis="' + jenisKey + '" value="' + escHtml(valTerakhir || '') + '"' + disabledAttr + ' oninput="onUbahTanggalTerakhir(' + asetId + ', \'' + jenisKey + '\', this.value)" onchange="onUbahTanggalTerakhir(' + asetId + ', \'' + jenisKey + '\', this.value)"\x3e' +
                            btnClearLast +
                        '\x3c/div\x3e' +
                    '\x3c/td\x3e' +
                    '\x3ctd\x3e' +
                        '\x3cdiv class="date-input-wrap"\x3e' +
                            '\x3cinput type="date" class="input-tgl-bayar is-next-input" id="tgl-next-' + jenisKey + '-' + asetId + '" data-aset-id="' + asetId + '" data-jenis="' + jenisKey + '" value="' + escHtml(nextYmd) + '"' + disabledAttr + ' title="Otomatis ter-generate, tetap bisa diedit manual" oninput="onUbahTanggalSelanjutnya(' + asetId + ', \'' + jenisKey + '\', this.value)" onchange="onUbahTanggalSelanjutnya(' + asetId + ', \'' + jenisKey + '\', this.value)"\x3e' +
                            btnClearNext +
                        '\x3c/div\x3e' +
                        '\x3cdiv class="next-meta-row"\x3e' +
                            '\x3cspan id="next-fmt-' + jenisKey + '-' + asetId + '" class="next-date-fmt ' + (isEmptyNext ? 'is-empty' : '') + '"\x3e' + escHtml(nextFmt) + '\x3c/span\x3e' +
                            '\x3cspan id="next-badge-' + jenisKey + '-' + asetId + '" class="due-badge due-' + escHtml(statusInfo.kode) + '"\x3e' + escHtml(statusInfo.label) + '\x3c/span\x3e' +
                        '\x3c/div\x3e' +
                    '\x3c/td\x3e' +
                '\x3c/tr\x3e'
            );
        }

        function buatKartuHtml(item) {
            const id = item.aset_id;
            const hasAlertMerah = (item.status_ringkas === 'segera' || item.status_ringkas === 'lewat');
            const infoFooter = item.updated_at
                ? 'Terakhir diperbarui: ' + escHtml(item.updated_at)
                : 'Belum ada jadwal tersimpan (opsional)';
            const tombolSimpanHtml = bolehEditKendaraan
                ? '\x3cbutton type="button" id="btn-simpan-kartu-' + id + '" class="btn-simpan-kartu" disabled title="Ubah tanggal terlebih dahulu untuk menyimpan jadwal" onclick="simpanPembayaranKendaraan(' + id + ', this)"\x3eSimpan Jadwal\x3c/button\x3e'
                : '\x3cspan style="font-size:11.5px;color:#64748b;font-weight:700;"\x3eMode Hanya Lihat\x3c/span\x3e';

            return (
                '\x3carticle class="kendaraan-card ' + (hasAlertMerah ? 'has-alert-merah' : '') + '" id="kartu-kendaraan-' + id + '" data-aset-id="' + id + '"\x3e' +
                    '\x3cdiv class="kendaraan-card-header"\x3e' +
                        '\x3cdiv class="kendaraan-meta-row"\x3e' +
                            '\x3cspan class="kode-aset-pill"\x3e' + escHtml(item.kode_aset || '-') + '\x3c/span\x3e' +
                            '\x3cspan class="cabang-pill"\x3e' + escHtml(item.kategori_nama || 'Kendaraan') + ' • ' + escHtml(item.cabang_nama || '-') + '\x3c/span\x3e' +
                        '\x3c/div\x3e' +
                        '\x3cdiv class="kendaraan-nama"\x3e' + escHtml(item.nama_tampil || item.nama_aset || 'Kendaraan') + '\x3c/div\x3e' +
                    '\x3c/div\x3e' +
                    '\x3cdiv class="kendaraan-card-body"\x3e' +
                        '\x3ctable class="jadwal-table"\x3e' +
                            '\x3cthead\x3e' +
                                '\x3ctr\x3e' +
                                    '\x3cth\x3eJenis Pembayaran\x3c/th\x3e' +
                                    '\x3cth\x3ePembayaran Terakhir\x3c/th\x3e' +
                                    '\x3cth\x3ePembayaran Selanjutnya (Dapat Diedit)\x3c/th\x3e' +
                                '\x3c/tr\x3e' +
                            '\x3c/thead\x3e' +
                            '\x3ctbody\x3e' +
                                buatBarisJadwalHtml(id, 'pajak_tahunan', 'Pajak per tahun', '+1 Tahun • Opsional', item.pajak_tahunan_terakhir, item.pajak_tahunan_selanjutnya) +
                                buatBarisJadwalHtml(id, 'pajak_5_tahunan', 'Pajak per 5 tahun', '+5 Tahun • Opsional', item.pajak_5_tahunan_terakhir, item.pajak_5_tahunan_selanjutnya) +
                                buatBarisJadwalHtml(id, 'kir', 'KIR', '+6 Bulan • Opsional', item.kir_terakhir, item.kir_selanjutnya) +
                            '\x3c/tbody\x3e' +
                        '\x3c/table\x3e' +
                    '\x3c/div\x3e' +
                    '\x3cdiv class="kendaraan-card-footer"\x3e' +
                        '\x3cspan id="feedback-kartu-' + id + '" class="card-feedback"\x3e' + infoFooter + '\x3c/span\x3e' +
                        tombolSimpanHtml +
                    '\x3c/div\x3e' +
                '\x3c/article\x3e'
            );
        }

        function filterDaftarKendaraan(keyword, cabangFilter, statusFilter) {
            return daftarKendaraanGlobal.filter(function (item) {
                if (cabangFilter !== 'Semua' && String(item.cabang_nama || '') !== cabangFilter) {
                    return false;
                }
                const adaIsi = Boolean(item.ada_isi || item.pajak_tahunan_terakhir || item.pajak_tahunan_selanjutnya || item.pajak_5_tahunan_terakhir || item.pajak_5_tahunan_selanjutnya || item.kir_terakhir || item.kir_selanjutnya);
                if (statusFilter === 'urgent' && item.status_ringkas !== 'segera' && item.status_ringkas !== 'lewat') return false;
                if (statusFilter === 'terisi' && !adaIsi) return false;
                if (statusFilter === 'kosong' && adaIsi) return false;
                if (statusFilter === 'segera' && item.status_ringkas !== 'segera') return false;
                if (statusFilter === 'lewat' && item.status_ringkas !== 'lewat') return false;

                if (keyword) {
                    const hay = [
                        item.kode_aset,
                        item.nama_aset,
                        item.merk,
                        item.nama_tampil,
                        item.kategori_nama,
                        item.cabang_nama
                    ].join(' ').toLowerCase();
                    if (hay.indexOf(keyword) === -1) return false;
                }
                return true;
            });
        }

        window.renderKartuKendaraan = function () {
            const grid = document.getElementById('grid-pembayaran-kendaraan');
            if (!grid) return;

            const keyword = (document.getElementById('input-cari-kendaraan')?.value || '').toLowerCase().trim();
            const cabangFilter = document.getElementById('filter-cabang-kendaraan')?.value || 'Semua';
            const statusFilter = document.getElementById('filter-status-kendaraan')?.value || 'Semua';

            const filtered = filterDaftarKendaraan(keyword, cabangFilter, statusFilter);

            if (filtered.length === 0) {
                grid.innerHTML =
                    '\x3cdiv class="empty-state-box"\x3e' +
                        '\x3ch3\x3eTidak ada data kendaraan yang sesuai\x3c/h3\x3e' +
                        '\x3cp\x3eBelum ada aset pada kategori Kendaraan yang cocok dengan filter pencarian saat ini.\x3c/p\x3e' +
                    '\x3c/div\x3e';
            } else {
                grid.innerHTML = filtered.map(buatKartuHtml).join('');
            }

            perbaruiKpiDanBadgeTab();
        };

        window.renderTabelRiwayat = function () {
            const tbody = document.getElementById('tbody-riwayat-kendaraan');
            if (!tbody) return;

            const keyword = (document.getElementById('input-cari-riwayat')?.value || '').toLowerCase().trim();
            const cabangFilter = document.getElementById('filter-cabang-riwayat')?.value || 'Semua';

            const rows = daftarRiwayatGlobal.filter(function (r) {
                if (cabangFilter !== 'Semua' && String(r.cabang_nama || '') !== cabangFilter) {
                    return false;
                }
                if (keyword) {
                    const hay = [
                        r.waktu_fmt,
                        r.kode_aset,
                        r.nama_aset,
                        r.merk,
                        r.nama_tampil,
                        r.cabang_nama,
                        r.user_nama,
                        r.user_role,
                        r.ringkasan_perubahan
                    ].join(' ').toLowerCase();
                    if (hay.indexOf(keyword) === -1) return false;
                }
                return true;
            });

            if (rows.length === 0) {
                tbody.innerHTML =
                    '\x3ctr\x3e' +
                        '\x3ctd colspan="6" style="text-align: center; padding: 36px 20px; color: #64748b; font-weight: 600;"\x3e' +
                            'Belum ada riwayat penyimpanan pembayaran kendaraan.' +
                        '\x3c/td\x3e' +
                    '\x3c/tr\x3e';
                return;
            }

            tbody.innerHTML = rows.map(function (r) {
                const isMaster = String(r.user_role || '').toLowerCase().indexOf('master') !== -1;
                const formatKolomJadwal = function (tLastFmt, tNextFmt) {
                    if ((!tLastFmt || tLastFmt === '-') && (!tNextFmt || tNextFmt === '-')) {
                        return '\x3cspan style="color:#94a3b8;font-style:italic;"\x3eKosong\x3c/span\x3e';
                    }
                    return (
                        '\x3cdiv style="font-size:11.5px;color:#475569;"\x3eTerakhir: \x3cstrong style="color:#0f172a;"\x3e' + escHtml(tLastFmt || '-') + '\x3c/strong\x3e\x3c/div\x3e' +
                        '\x3cdiv style="font-size:11.5px;color:#1d4ed8;margin-top:2px;"\x3eSelanjutnya: \x3cstrong\x3e' + escHtml(tNextFmt || '-') + '\x3c/strong\x3e\x3c/div\x3e'
                    );
                };

                return (
                    '\x3ctr\x3e' +
                        '\x3ctd style="white-space: nowrap; font-weight: 700; color: #334155;"\x3e' + escHtml(r.waktu_fmt || '-') + '\x3c/td\x3e' +
                        '\x3ctd\x3e' +
                            '\x3cdiv style="font-weight: 800; color: var(--primary-color);"\x3e' + escHtml(r.kode_aset || '-') + '\x3c/div\x3e' +
                            '\x3cdiv style="font-weight: 700; color: #0f172a; margin-top: 2px;"\x3e' + escHtml(r.nama_tampil || r.nama_aset || '-') + '\x3c/div\x3e' +
                            '\x3cdiv style="font-size: 11px; color: #64748b; margin-top: 1px;"\x3eCabang: ' + escHtml(r.cabang_nama || '-') + '\x3c/div\x3e' +
                        '\x3c/td\x3e' +
                        '\x3ctd\x3e' + formatKolomJadwal(r.pajak_tahunan_terakhir_fmt, r.pajak_tahunan_selanjutnya_fmt) + '\x3c/td\x3e' +
                        '\x3ctd\x3e' + formatKolomJadwal(r.pajak_5_tahunan_terakhir_fmt, r.pajak_5_tahunan_selanjutnya_fmt) + '\x3c/td\x3e' +
                        '\x3ctd\x3e' + formatKolomJadwal(r.kir_terakhir_fmt, r.kir_selanjutnya_fmt) + '\x3c/td\x3e' +
                        '\x3ctd\x3e' +
                            '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(r.user_nama || 'Admin') + '\x3c/div\x3e' +
                            '\x3cspan class="role-pill ' + (isMaster ? 'is-master' : '') + '"\x3e' + escHtml(r.user_role || 'Admin') + '\x3c/span\x3e' +
                        '\x3c/td\x3e' +
                    '\x3c/tr\x3e'
                );
            }).join('');
        };

        // [KUIZ-PDF] FRONTEND JS: Merakit ulang URL query string (?q=...&cabang=...&status=...) ke tombol link PDF secara dinamis setiap filter berubah agar hasil PDF sesuai filter tabel
        function perbaruiLinkEksporLaporan() {
            const keyword = (document.getElementById('input-cari-laporan')?.value || '').trim();
            const cabangFilter = document.getElementById('filter-cabang-laporan')?.value || 'Semua';
            const statusFilter = document.getElementById('filter-status-laporan')?.value || 'Semua';

            const params = new URLSearchParams();
            if (keyword !== '') params.set('q', keyword);
            if (cabangFilter !== 'Semua') params.set('cabang', cabangFilter);
            if (statusFilter !== 'Semua') params.set('status', statusFilter);
            const qs = params.toString() ? ('?' + params.toString()) : '';

            const linkExcel = document.getElementById('link-export-excel-kendaraan');
            const linkPdf = document.getElementById('link-export-pdf-kendaraan');
            if (linkExcel && BASE_EXPORT_EXCEL_URL) linkExcel.href = BASE_EXPORT_EXCEL_URL + qs;
            if (linkPdf && BASE_EXPORT_PDF_URL) linkPdf.href = BASE_EXPORT_PDF_URL + qs;
        }

        window.renderTabelLaporan = function () {
            const tbody = document.getElementById('tbody-laporan-kendaraan');
            if (!tbody) return;

            const keyword = (document.getElementById('input-cari-laporan')?.value || '').toLowerCase().trim();
            const cabangFilter = document.getElementById('filter-cabang-laporan')?.value || 'Semua';
            const statusFilter = document.getElementById('filter-status-laporan')?.value || 'Semua';

            perbaruiLinkEksporLaporan();

            const filtered = filterDaftarKendaraan(keyword, cabangFilter, statusFilter);

            if (filtered.length === 0) {
                tbody.innerHTML =
                    '\x3ctr\x3e' +
                        '\x3ctd colspan="8" style="text-align: center; padding: 36px 20px; color: #64748b; font-weight: 600;"\x3e' +
                            'Tidak ada data kendaraan yang sesuai dengan filter laporan.' +
                        '\x3c/td\x3e' +
                    '\x3c/tr\x3e';
                return;
            }

            const buatSelJadwalLap = function (lastFmt, nextFmt, statusObj) {
                const stKode = (statusObj && statusObj.kode) ? statusObj.kode : 'kosong';
                const stLabel = (statusObj && statusObj.label) ? statusObj.label : 'Belum Diisi';
                return (
                    '\x3cdiv style="font-size:11.5px;color:#475569;"\x3eTerakhir: \x3cstrong style="color:#0f172a;"\x3e' + escHtml(lastFmt || '-') + '\x3c/strong\x3e\x3c/div\x3e' +
                    '\x3cdiv style="font-size:11.5px;color:#1d4ed8;margin-top:2px;"\x3eSelanjutnya: \x3cstrong\x3e' + escHtml(nextFmt || '-') + '\x3c/strong\x3e\x3c/div\x3e' +
                    '\x3cspan class="due-badge due-' + escHtml(stKode) + '" style="margin-top:4px;"\x3e' + escHtml(stLabel) + '\x3c/span\x3e'
                );
            };

            tbody.innerHTML = filtered.map(function (it, idx) {
                const isBarisMerah = (it.status_ringkas === 'segera' || it.status_ringkas === 'lewat');
                return (
                    '\x3ctr class="' + (isBarisMerah ? 'row-laporan-merah' : '') + '"\x3e' +
                        '\x3ctd style="text-align: center; font-weight: 700; color: #64748b;"\x3e' + (idx + 1) + '\x3c/td\x3e' +
                        '\x3ctd style="font-weight: 800; color: var(--primary-color); white-space: nowrap;"\x3e' + escHtml(it.kode_aset || '-') + '\x3c/td\x3e' +
                        '\x3ctd\x3e' +
                            '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(it.nama_aset || '-') + '\x3c/div\x3e' +
                            (it.merk ? '\x3cdiv style="font-size: 11px; color: #64748b;"\x3eMerk: ' + escHtml(it.merk) + '\x3c/div\x3e' : '') +
                        '\x3c/td\x3e' +
                        '\x3ctd style="font-weight: 600;"\x3e' + escHtml(it.cabang_nama || '-') + '\x3c/td\x3e' +
                        '\x3ctd\x3e' + buatSelJadwalLap(it.pajak_tahunan_terakhir_fmt, it.pajak_tahunan_selanjutnya_fmt, it.pajak_tahunan_status) + '\x3c/td\x3e' +
                        '\x3ctd\x3e' + buatSelJadwalLap(it.pajak_5_tahunan_terakhir_fmt, it.pajak_5_tahunan_selanjutnya_fmt, it.pajak_5_tahunan_status) + '\x3c/td\x3e' +
                        '\x3ctd\x3e' + buatSelJadwalLap(it.kir_terakhir_fmt, it.kir_selanjutnya_fmt, it.kir_status) + '\x3c/td\x3e' +
                        '\x3ctd style="white-space: nowrap; font-size: 11.5px; color: #64748b;"\x3e' + escHtml(it.updated_at || '-') + '\x3c/td\x3e' +
                    '\x3c/tr\x3e'
                );
            }).join('');
        };

        window.onUbahTanggalTerakhir = function (asetId, jenisKey, nilaiYmd) {
            const nextAutoYmd = hitungTanggalSelanjutnyaJs(nilaiYmd, jenisKey);
            const inpNext = document.getElementById('tgl-next-' + jenisKey + '-' + asetId);
            if (inpNext) {
                inpNext.value = nextAutoYmd;
            }
            perbaruiInfoTampilanNext(asetId, jenisKey, nextAutoYmd);
            tandaiKartuDirty(asetId);
        };

        window.onUbahTanggalSelanjutnya = function (asetId, jenisKey, nilaiNextYmd) {
            perbaruiInfoTampilanNext(asetId, jenisKey, nilaiNextYmd);
            tandaiKartuDirty(asetId);
        };

        window.kosongkanTanggalTerakhir = function (asetId, jenisKey) {
            const inpLast = document.getElementById('tgl-last-' + jenisKey + '-' + asetId);
            if (!inpLast || inpLast.disabled) return;
            inpLast.value = '';
            window.onUbahTanggalTerakhir(asetId, jenisKey, '');
        };

        window.kosongkanTanggalSelanjutnya = function (asetId, jenisKey) {
            const inpNext = document.getElementById('tgl-next-' + jenisKey + '-' + asetId);
            if (!inpNext || inpNext.disabled) return;
            inpNext.value = '';
            window.onUbahTanggalSelanjutnya(asetId, jenisKey, '');
        };

        window.simpanPembayaranKendaraan = async function (asetId, btnEl) {
            const item = daftarKendaraanGlobal.find(function (x) { return String(x.aset_id) === String(asetId); });
            if (!item) return;
            if (!apakahKartuAdaPerubahan(asetId)) {
                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.classList.remove('is-dirty');
                }
                return;
            }

            const inpP1Last = document.getElementById('tgl-last-pajak_tahunan-' + asetId);
            const inpP1Next = document.getElementById('tgl-next-pajak_tahunan-' + asetId);
            const inpP5Last = document.getElementById('tgl-last-pajak_5_tahunan-' + asetId);
            const inpP5Next = document.getElementById('tgl-next-pajak_5_tahunan-' + asetId);
            const inpKirLast = document.getElementById('tgl-last-kir-' + asetId);
            const inpKirNext = document.getElementById('tgl-next-kir-' + asetId);
            const fbEl = document.getElementById('feedback-kartu-' + asetId);
            const kartu = document.getElementById('kartu-kendaraan-' + asetId);

            const teksAwal = btnEl ? btnEl.textContent : 'Simpan Jadwal';
            if (btnEl) {
                btnEl.disabled = true;
                btnEl.textContent = 'Menyimpan...';
            }

            try {
                const res = await fetch(item.simpan_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN_KENDARAAN
                    },
                    body: JSON.stringify({
                        pajak_tahunan_terakhir: inpP1Last ? inpP1Last.value : '',
                        pajak_tahunan_selanjutnya: inpP1Next ? inpP1Next.value : '',
                        pajak_5_tahunan_terakhir: inpP5Last ? inpP5Last.value : '',
                        pajak_5_tahunan_selanjutnya: inpP5Next ? inpP5Next.value : '',
                        kir_terakhir: inpKirLast ? inpKirLast.value : '',
                        kir_selanjutnya: inpKirNext ? inpKirNext.value : ''
                    })
                });

                const data = await res.json();
                if (res.ok && data && data.success) {
                    dirtyCardIds.delete(String(asetId));
                    if (data.item) {
                        const idx = daftarKendaraanGlobal.findIndex(function (x) { return String(x.aset_id) === String(asetId); });
                        if (idx !== -1) {
                            daftarKendaraanGlobal[idx] = data.item;
                        }
                    }
                    if (data.riwayat_baru) {
                        daftarRiwayatGlobal = [data.riwayat_baru].concat(
                            daftarRiwayatGlobal.filter(function (r) { return String(r.id) !== String(data.riwayat_baru.id); })
                        ).slice(0, 300);
                    }

                    if (kartu) kartu.classList.remove('is-dirty');
                    if (btnEl) btnEl.classList.remove('is-dirty');
                    if (fbEl) {
                        fbEl.className = 'card-feedback is-success';
                        fbEl.textContent = '✓ Tersimpan & dicatat di Riwayat (' + ((data.item && data.item.updated_at) || 'Baru saja') + ')';
                    }

                    perbaruiKpiDanBadgeTab();
                    window.renderTabelRiwayat();
                    window.renderTabelLaporan();
                    if (data.kendaraan_due && typeof window.perbaruiTopbarKendaraanDue === 'function') {
                        window.perbaruiTopbarKendaraanDue(data.kendaraan_due);
                    }

                    const toastEl = document.getElementById('toast-pembayaran-kendaraan');
                    const teksToast = document.getElementById('teks-toast-kendaraan');
                    if (toastEl && teksToast) {
                        teksToast.textContent = data.message || 'Jadwal pembayaran kendaraan berhasil disimpan.';
                        toastEl.style.display = 'flex';
                        setTimeout(function () { toastEl.style.display = 'none'; }, 4000);
                    }
                } else {
                    const errMsg = (data && data.message) ? data.message : 'Gagal menyimpan jadwal pembayaran kendaraan.';
                    if (fbEl) {
                        fbEl.className = 'card-feedback is-error';
                        fbEl.textContent = errMsg;
                    } else {
                        alert(errMsg);
                    }
                }
            } catch (err) {
                if (fbEl) {
                    fbEl.className = 'card-feedback is-error';
                    fbEl.textContent = 'Terjadi kesalahan jaringan saat menyimpan.';
                } else {
                    alert('Terjadi kesalahan jaringan saat menyimpan.');
                }
            } finally {
                if (btnEl) {
                    const masihAdaPerubahan = apakahKartuAdaPerubahan(asetId);
                    btnEl.disabled = !masihAdaPerubahan;
                    btnEl.classList.toggle('is-dirty', masihAdaPerubahan);
                    btnEl.title = masihAdaPerubahan
                        ? 'Klik untuk menyimpan perubahan jadwal'
                        : 'Ubah tanggal terlebih dahulu untuk menyimpan jadwal';
                    btnEl.textContent = teksAwal;
                }
            }
        };

        window.bukaSubTabKendaraan = function (tabKey, updateUrl = true) {
            const validTabs = ['jadwal', 'riwayat', 'laporan'];
            const target = validTabs.indexOf(tabKey) !== -1 ? tabKey : 'jadwal';

            document.querySelectorAll('.btn-subtab').forEach(function (btn) {
                btn.classList.toggle('active', btn.getAttribute('data-subtab') === target);
            });
            document.querySelectorAll('.subpage-panel').forEach(function (panel) {
                panel.classList.toggle('active', panel.id === 'panel-subtab-' + target);
            });

            if (target === 'riwayat') {
                window.renderTabelRiwayat();
            } else if (target === 'laporan') {
                window.renderTabelLaporan();
            }

            if (updateUrl && window.history && window.history.replaceState) {
                const urlBaru = new URL(window.location.href);
                urlBaru.searchParams.set('tab', target);
                window.history.replaceState({ tab: target }, '', urlBaru.toString());
            }

            if (updateUrl && window.scrollY > 120) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        };

        function sinkronkanTinggiFixedNavbar() {
            const navEl = document.getElementById('pk-fixed-navbar');
            if (!navEl) return;
            const h = Math.ceil(navEl.getBoundingClientRect().height);
            if (h > 0) {
                document.documentElement.style.setProperty('--pk-navbar-height', h + 'px');
            }
        }

        window.sinkronkanPermissionPembayaranKendaraan = function (perms) {
            if (!perms || !perms.pembayaran_kendaraan) return;
            const p = perms.pembayaran_kendaraan;
            const nextEdit = !!p.view && !!p.edit;
            const nextEkspor = !!p.view && (p.export !== undefined ? !!p.export : true);
            const berubah = (nextEdit !== bolehEditKendaraan) || (nextEkspor !== bolehEksporKendaraan);
            bolehEditKendaraan = nextEdit;
            bolehEksporKendaraan = nextEkspor;
            if (berubah) {
                if (!bolehEditKendaraan) {
                    dirtyCardIds.clear();
                }
                window.renderKartuKendaraan();
                perbaruiKpiDanBadgeTab();
            }
        };

        let sedangPollKendaraan = false;
        async function pollPembayaranKendaraanRealtime() {
            if (sedangPollKendaraan || document.hidden || !POLL_URL_KENDARAAN) return;

            sedangPollKendaraan = true;
            try {
                const urlPoll = new URL(POLL_URL_KENDARAAN, window.location.origin);
                urlPoll.searchParams.set('_poll_pembayaran_kendaraan_rt', Date.now());

                const res = await fetch(urlPoll.toString(), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Cache-Control': 'no-cache'
                    }
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data && data.success) {
                        const itemsBerubah = Array.isArray(data.items) && JSON.stringify(daftarKendaraanGlobal) !== JSON.stringify(data.items);
                        const riwayatBerubah = Array.isArray(data.riwayat) && JSON.stringify(daftarRiwayatGlobal) !== JSON.stringify(data.riwayat);
                        const editBerubah = typeof data.boleh_edit === 'boolean' && data.boleh_edit !== bolehEditKendaraan;
                        const eksporBerubah = typeof data.boleh_ekspor === 'boolean' && data.boleh_ekspor !== bolehEksporKendaraan;

                        if (typeof data.boleh_edit === 'boolean') bolehEditKendaraan = data.boleh_edit;
                        if (typeof data.boleh_ekspor === 'boolean') bolehEksporKendaraan = data.boleh_ekspor;

                        if (riwayatBerubah) {
                            daftarRiwayatGlobal = data.riwayat;
                            window.renderTabelRiwayat();
                        }

                        if (itemsBerubah || editBerubah || eksporBerubah) {
                            if (Array.isArray(data.items)) {
                                daftarKendaraanGlobal = data.items;
                            }
                            window.renderTabelLaporan();

                            // Jangan timpa DOM kartu jika user sedang mengetik/memiliki perubahan belum disimpan di tab Jadwal
                            const activeEl = document.activeElement;
                            const sedangFokusInputTgl = activeEl && activeEl.classList && activeEl.classList.contains('input-tgl-bayar');
                            if (dirtyCardIds.size === 0 && !sedangFokusInputTgl) {
                                window.renderKartuKendaraan();
                            }
                        }

                        if (data.kendaraan_due && typeof window.perbaruiTopbarKendaraanDue === 'function') {
                            window.perbaruiTopbarKendaraanDue(data.kendaraan_due);
                        }

                        if (itemsBerubah || riwayatBerubah || editBerubah || eksporBerubah) {
                            perbaruiKpiDanBadgeTab();
                        }
                    }
                }
            } catch (e) {
            } finally {
                sedangPollKendaraan = false;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const params = new URLSearchParams(window.location.search);
            if (params.get('filter_urgent') === '1') {
                const selJadwal = document.getElementById('filter-status-kendaraan');
                const selLaporan = document.getElementById('filter-status-laporan');
                if (selJadwal) selJadwal.value = 'urgent';
                if (selLaporan) selLaporan.value = 'urgent';
            }

            window.renderKartuKendaraan();
            window.renderTabelRiwayat();
            window.renderTabelLaporan();
            perbaruiKpiDanBadgeTab();

            const tabAwal = params.get('tab') || 'jadwal';
            window.bukaSubTabKendaraan(tabAwal, false);

            sinkronkanTinggiFixedNavbar();
            window.addEventListener('resize', sinkronkanTinggiFixedNavbar);
            if (typeof ResizeObserver === 'function') {
                const navObsEl = document.getElementById('pk-fixed-navbar');
                if (navObsEl) {
                    new ResizeObserver(sinkronkanTinggiFixedNavbar).observe(navObsEl);
                }
            }

            setInterval(pollPembayaranKendaraanRealtime, 2500);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) pollPembayaranKendaraanRealtime();
            });
        });
    </script>
</body>

</html>
