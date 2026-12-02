# Inventaris DMK

Sistem inventaris aset dan stok DMK, terdiri dari dua project:

| Folder | Isi | Panduan |
| --- | --- | --- |
| [`website/`](website/) | Aplikasi web dan REST API (Laravel, PHP 8.3) | [website/README.md](website/README.md) |
| [`mobile/`](mobile/) | Aplikasi Android untuk user cabang (Kotlin) | [mobile/README.md](mobile/README.md) |

## Langkah Singkat

```bash
git clone https://github.com/satriamikaanjay/inventaris-dmk.git
cd inventaris-dmk
```

1. **Web dulu**: ikuti [website/README.md](website/README.md) (install dependensi, siapkan `.env`, `php artisan migrate --seed`, lalu `php artisan serve --host=0.0.0.0 --port=8000`).
2. **Mobile**: buka folder `mobile/` di Android Studio, tunggu Gradle Sync, lalu jalankan. Detail ada di [mobile/README.md](mobile/README.md). Aplikasi mobile butuh web yang sudah berjalan.

## Branch

| Branch | Isi |
| --- | --- |
| `main` | Gabungan `website/` dan `mobile/` |
| `Satria-(masteradmin)` | Web (Laravel), versi terbaru |
| `Naila-(Admin)` | Web (Laravel), disamakan dengan branch Satria |
| `Dewi-(user-mobile)` | Mobile (Android) |

Catatan: di branch web dan mobile, isi project ada langsung di root repository (tanpa folder `website/` atau `mobile/`).
