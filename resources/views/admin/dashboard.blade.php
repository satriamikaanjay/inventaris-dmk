@php

    $__cekRoleUserDash = \Illuminate\Support\Facades\Auth::check()
        ? strtolower(str_replace(' ', '_', trim((string) (\Illuminate\Support\Facades\Auth::user()->role ?? ''))))
        : '';

    if ($__cekRoleUserDash === 'master_admin' || $__cekRoleUserDash === 'masteradmin') {
        $targetRedirectMaster = \Illuminate\Support\Facades\Route::has('masteradmin.dashboard')
            ? route('masteradmin.dashboard')
            : url('/masteradmin');
        header('Location: ' . $targetRedirectMaster);
        exit;
    }

    session(['active_sidebar_panel' => 'admin']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  	<meta charset="utf-8">
  	<meta name="viewport" content="width=device-width, initial-scale=1.0">
  	<title>Dashboard Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
  	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Coda+Caption:wght@800&display=swap" />
  	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />

  	<style>
    		:root {
      			--primary-color: #1a4f91;
      			--secondary-color: #10b981;
      			--warning-color: #f59e0b;
      			--bg-light: #f8fafc;
      			--text-color: #000;
      			--text-muted: rgba(0, 0, 0, 0.45);
      			--border-color: rgba(0, 0, 0, 0.15);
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

    		sidebar {
      			width: var(--sidebar-width);
      			background-color: #ffffff;
      			border-right: 1px solid var(--border-color);
      			display: flex;
      			flex-direction: column;
      			position: fixed;
      			top: 0;
      			bottom: 0;
      			left: 0;
      			z-index: 100;
      			overflow-y: auto;
      			transition: transform 0.3s ease;
    		}

    		.sidebar-brand {
      			display: flex;
      			align-items: center;
      			padding: 20px;
      			gap: 12px;
    		}

    		.brand-logo {
      			background-color: transparent;
      			width: 48px;
      			height: 44px;
      			display: flex;
      			align-items: center;
      			justify-content: center;
      			border-radius: 8px;
      			overflow: hidden;
      			flex-shrink: 0;
    		}

    		.brand-logo img {
      			width: 100%;
      			height: 100%;
      			object-fit: contain;
      			display: block;
    		}

    		.brand-text span {
      			display: block;
    		}

    		.brand-text .sistem {
      			font-weight: 800;
      			font-size: 18px;
    		}

    		.brand-text .master-admin {
      			font-size: 13px;
      			color: var(--text-muted);
    		}

    		.sidebar-menu {
      			padding: 10px 20px;
      			flex-grow: 1;
    		}

    		.menu-section-title {
      			font-size: 12px;
      			font-weight: 700;
      			color: rgba(0, 0, 0, 0.35);
      			margin: 15px 0 8px 0;
      			letter-spacing: 0.5px;
    		}

    		.menu-item {
      			display: flex;
      			align-items: center;
      			gap: 12px;
      			padding: 10px 12px;
      			color: var(--text-muted);
      			text-decoration: none;
      			border-radius: 8px;
      			font-weight: 500;
      			font-size: 14px;
      			margin-bottom: 4px;
      			transition: background 0.2s, color 0.2s;
    		}

    		.menu-item svg {
      			width: 20px;
      			height: 20px;
      			fill: currentColor;
      			flex-shrink: 0;
    		}

    		.menu-item:hover, .menu-item.active {
      			background-color: var(--primary-color);
      			color: #fff;
    		}

    		.sidebar-user {
      			padding: 15px 20px;
      			border-top: 1px solid var(--border-color);
      			display: flex;
      			align-items: center;
      			gap: 12px;
      			background: #fff;
    		}

    		.user-avatar {
      			background-color: var(--primary-color);
      			color: #fff;
      			font-family: 'Coda Caption', sans-serif;
      			font-size: 18px;
      			width: 40px;
      			height: 40px;
      			display: flex;
      			align-items: center;
      			justify-content: center;
      			border-radius: 50%;
    		}

    		.user-info .user-name {
      			font-size: 14px;
      			font-weight: 600;
    		}

    		.user-info .user-role {
      			font-size: 12px;
      			color: var(--text-muted);
    		}

    		main {
      			margin-left: var(--sidebar-width);
      			flex-grow: 1;
      			padding: 25px;
      			display: flex;
      			flex-direction: column;
      			gap: 25px;
      			width: calc(100% - var(--sidebar-width));
    		}

    		.main-header {
      			display: flex;
      			justify-content: space-between;
      			align-items: center;
      			flex-wrap: wrap;
      			gap: 15px;
    		}

    		.header-title h1 {
      			font-size: 26px;
      			font-weight: 700;
    		}

    		.header-title p {
      			font-size: 14px;
      			color: var(--text-muted);
      			font-weight: 500;
    		}

    		.search-bar {
      			background: #e5e7eb;
      			padding: 8px 15px;
      			border-radius: 20px;
      			display: flex;
      			align-items: center;
      			gap: 10px;
      			width: 250px;
    		}

    		.search-bar input {
      			border: none;
      			background: transparent;
      			outline: none;
      			width: 100%;
      			font-size: 14px;
    		}

    		.stats-grid {
      			display: grid;
      			grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      			gap: 20px;
    		}

    		.stat-card {
      			background: #fff;
      			padding: 20px;
      			border-radius: 15px;
      			box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      			border: 1px solid var(--border-color);
      			display: flex;
      			flex-direction: column;
      			gap: 10px;
    		}

    		.stat-card .stat-value {
      			font-size: 24px;
      			font-weight: 700;
    		}

    		.stat-card .stat-desc {
      			font-size: 13px;
      			color: var(--text-muted);
    		}

    		.dashboard-grid-row {
      			display: grid;
      			grid-template-columns: 2fr 1fr;
      			gap: 20px;
    		}

    		@media (max-width: 1024px) {
      			.dashboard-grid-row {
        				grid-template-columns: 1fr;
      			}
    		}

    		.card-box {
      			background: #fff;
      			padding: 20px;
      			border-radius: 20px;
      			box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      			border: 1px solid var(--border-color);
    		}

    		.chart-header {
      			display: flex;
      			justify-content: space-between;
      			align-items: center;
      			margin-bottom: 20px;
      			flex-wrap: wrap;
      			gap: 10px;
    		}

    		.chart-filters {
      			display: flex;
      			gap: 8px;
    		}

    		.filter-btn {
      			background: #e5e7eb;
      			border: none;
      			padding: 6px 14px;
      			border-radius: 8px;
      			font-size: 13px;
      			font-weight: 600;
      			cursor: pointer;
      			color: #71717a;
    		}

    		.filter-btn.active {
      			background: #000;
      			color: #fff;
    		}

    		.chart-bars-container {
      			display: flex;
      			justify-content: space-around;
      			align-items: flex-end;
      			height: 220px;
      			padding-top: 20px;
      			border-bottom: 2px solid #e5e7eb;
    		}

    		.bar-group {
      			display: flex;
      			flex-direction: column;
      			align-items: center;
      			gap: 8px;
      			flex: 1;
    		}

    		.bar-value {
      			font-size: 12px;
      			font-weight: 600;
    		}

    		.bar {
      			width: 36px;
      			background-color: #2f6aa7;
      			border-radius: 8px 8px 0 0;
    		}

    		.chart-legends {
      			display: flex;
      			justify-content: center;
      			gap: 20px;
      			margin-top: 15px;
      			font-size: 13px;
    		}

    		.legend-item {
      			display: flex;
      			align-items: center;
      			gap: 6px;
    		}

    		.legend-dot {
      			width: 12px;
      			height: 12px;
      			border-radius: 50%;
    		}

    		.log-list {
      			display: flex;
      			flex-direction: column;
      			gap: 15px;
      			margin-top: 15px;
    		}

    		.log-item .log-content h4 {
      			font-size: 13px;
      			font-weight: 600;
    		}

    		.log-item .log-content span {
      			font-size: 12px;
      			color: var(--text-muted);
    		}

    		.action-buttons-grid {
      			display: grid;
      			grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      			gap: 15px;
    		}

    		.action-btn {
      			padding: 15px;
      			border-radius: 12px;
      			border: 1px solid var(--border-color);
      			display: flex;
      			align-items: center;
      			justify-content: center;
      			gap: 10px;
      			font-weight: 600;
      			font-size: 14px;
      			cursor: pointer;
      			text-decoration: none;
      			transition: opacity 0.2s;
    		}

    		.action-btn.primary { background: var(--primary-color); color: #fff; border: none; }
    		.action-btn.secondary { background: #fff; color: var(--primary-color); }
    		.action-btn.success { background: var(--secondary-color); color: #fff; border: none; }
    		.action-btn:hover { opacity: 0.9; }

    		.tables-grid-row {
      			display: grid;
      			grid-template-columns: 1fr 1fr;
      			gap: 20px;
    		}

    		@media (max-width: 1024px) {
      			.tables-grid-row {
        				grid-template-columns: 1fr;
      			}
    		}

    		.data-table {
      			width: 100%;
      			border-collapse: collapse;
      			margin-top: 15px;
    		}

    		.data-table th {
      			font-size: 11px;
      			color: var(--text-muted);
      			text-align: left;
      			padding: 8px 10px;
      			border-bottom: 1px solid var(--border-color);
    		}

    		.data-table td {
      			font-size: 13px;
      			padding: 10px;
      			border-bottom: 1px solid rgba(0,0,0,0.05);
    		}

    		@media (max-width: 768px) {
      			sidebar {
        				transform: translateX(-100%);
      			}
      			main {
        				margin-left: 0;
        				width: 100%;
        				padding: 15px;
      			}
    		}
  	</style>
</head>
<body>

  	@include('layouts.adminsidebar')

  	<main>
        @include('layouts.dashboard_konten', ['isMasterAdmin' => false, 'judul' => 'Dashboard Admin'])
    </main>
</body>
</html>
