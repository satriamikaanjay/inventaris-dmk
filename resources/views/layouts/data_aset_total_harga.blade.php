<div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 15px;">
    <h3 style="font-size: 16px; color: var(--primary-color);">Daftar Aset Terdaftar</h3>
    <div style="display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 8px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px; font-weight: 600;">
        <span>Total Harga:</span>
        <strong id="total-harga-aset" style="font-size: 15px;">Rp {{ number_format($totalHarga ?? 0, 0, ',', '.') }}</strong>
    </div>
    <span style="font-size: 11.5px; color: var(--text-muted);">Mengikuti filter. Aset yang sama dihitung 1 kali.</span>
</div>
