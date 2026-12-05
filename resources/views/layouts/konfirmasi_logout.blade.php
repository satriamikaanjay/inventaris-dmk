@once
<style>
    .dialog-logout { margin: auto; border: none; border-radius: 14px; padding: 24px; width: calc(100% - 32px); max-width: 320px; text-align: center; background: #fff; box-shadow: 0 22px 45px rgba(15, 23, 42, 0.28); font-family: 'Inter', sans-serif; }
    .dialog-logout::backdrop { background: rgba(15, 23, 42, 0.55); }
    .dialog-logout h3 { margin: 0 0 18px; font-size: 16px; font-weight: 700; color: #0f172a; }
    .dialog-logout-aksi { display: flex; gap: 10px; }
    .dialog-logout-aksi button { flex: 1; padding: 10px 12px; border-radius: 8px; font-size: 13px; font-weight: 700; font-family: inherit; cursor: pointer; }
    .dialog-logout-batal { background: #fff; border: 1px solid #cbd5e1; color: #334155; }
    .dialog-logout-keluar { background: #dc2626; border: 1px solid #dc2626; color: #fff; }
</style>

<dialog id="dialog-konfirmasi-logout" class="dialog-logout" aria-labelledby="judul-konfirmasi-logout">
    <h3 id="judul-konfirmasi-logout">Yakin keluar dari akun?</h3>
    <div class="dialog-logout-aksi">
        <button type="button" class="dialog-logout-batal" data-logout-batal autofocus>Batal</button>
        <button type="button" class="dialog-logout-keluar" data-logout-keluar>Ya, Keluar</button>
    </div>
</dialog>

<script>
    (function () {
        let formLogout = null;

        // Fase capture di window agar loading & listener submit lain baru jalan setelah dikonfirmasi.
        window.addEventListener('submit', function (e) {
            const form = e.target;
            const dialog = document.getElementById('dialog-konfirmasi-logout');
            if (!dialog || !(form.getAttribute('action') || '').includes('logout')) return;
            if (form.dataset.logoutDikonfirmasi === '1') {
                delete form.dataset.logoutDikonfirmasi;
                return;
            }

            e.preventDefault();
            e.stopImmediatePropagation();
            formLogout = form;
            if (!dialog.open) dialog.showModal();
        }, true);

        document.addEventListener('click', function (e) {
            const dialog = document.getElementById('dialog-konfirmasi-logout');
            if (!dialog) return;

            if (e.target.closest('[data-logout-batal]')) {
                dialog.close();
            } else if (e.target.closest('[data-logout-keluar]') && formLogout) {
                dialog.close();
                formLogout.dataset.logoutDikonfirmasi = '1';
                formLogout.requestSubmit();
            }
        });
    })();
</script>
@endonce
