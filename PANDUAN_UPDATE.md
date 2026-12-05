# Panduan Update Sistem Buper Jepara

Fitur `update_sistem.php` menarik ZIP dari GitHub lalu memasang file yang sudah diverifikasi. Tujuannya: pembaruan tetap bisa dilakukan dari dashboard, tetapi tidak bisa dipakai untuk menyisipkan backdoor lewat repository atau koneksi yang dimanipulasi.

## Cara kerja pengamanan

1. Sebelum push, `tools/make_update_manifest.php` membuat `update_manifest.json` berisi daftar file dan hash SHA-256 tiap file.
2. Manifest ditandatangani dengan HMAC-SHA256 memakai `UPDATE_SECRET`.
3. Saat update, server mengunduh ZIP dari GitHub, mengambil manifest dan signature dari ZIP, lalu memverifikasi signature dengan secret yang sama.
4. Server memeriksa hash setiap file. File yang isinya berbeda dari manifest ditolak.
5. Path file dibatasi. File di luar daftar aman, file traversal (`../`), `.htaccess`, `update_sistem.php`, `uploads/`, `sql/`, `config/koneksi.php`, `config/update_secret.php`, dan `tools/` tidak akan pernah ditimpa.
6. Isi file PHP dipindai pola berbahaya (`eval`, `exec`, `system`, `shell_exec`, `assert`, `phpinfo`, dan sejenisnya). Temuan menolak seluruh update.
7. Manifest dengan waktu lebih lama atau sama dengan update terakhir ditolak, sehingga ZIP lama tidak bisa diputar ulang.
8. Semua file diverifikasi ke folder sementara sebelum menyentuh webroot. Sebelum menimpa, file lama dibackup ke folder temp sistem (di luar webroot). Backup disimpan maksimal 10 versi terbaru dan maksimal 30 hari, lalu dibersihkan otomatis. Jika penyalinan gagal, file otomatis dikembalikan dari backup.

Kalau signature tidak valid, update langsung ditolak. Ini yang mencegah orang yang bisa menulis ke repository GitHub (tanpa memegang secret) mengirim kode berbahaya.

## Setup sekali saja

Secret sudah dibuat di `config/update_secret.php` pada mesin pengembangan. File ini di-ignore oleh git dan diblokir dari web.

Di hosting, pilih salah satu:

- Salin file `config/update_secret.php` yang sama persis ke hosting, atau
- Set environment variable `UPDATE_SECRET` di hosting dengan nilai secret yang sama (minimal 32 karakter).

Nilai secret harus identik di mesin pengembangan dan hosting. Kalau berbeda, update akan selalu ditolak dengan pesan `Signature update tidak valid`.

Membuat secret baru (hati-hati: hosting harus ikut diganti):

```bat
php tools\generate_update_secret.php --force
```

Persyaratan hosting:

- PHP 8.x dengan ekstensi `curl`, `zip`, dan `openssl`.
- Folder temp sistem (`sys_get_temp_dir()`) dapat ditulis, untuk backup sebelum update.
- Server boleh melakukan koneksi keluar HTTPS ke `github.com` dan `codeload.github.com`.
- `config/` dan `tools/` tidak dapat diakses dari browser.

## Alur rilis

Cara otomatis (disarankan):

```bat
deploy.bat
```

`deploy.bat` sekarang menjalankan `php tools\make_update_manifest.php` sebelum `git add`, lalu commit dan push. Manifest dan signature ikut terkirim.

Cara manual:

```bat
php tools\make_update_manifest.php
git add -A
git commit -m "Perbaikan ..."
git push origin main
```

Jangan mengubah file setelah manifest dibuat dan sebelum commit, karena hash bisa tidak cocok dan update akan ditolak. File `.gitattributes` sudah diset `* -text` agar Git tidak mengubah line ending; kalau line ending berubah, hash ikut berubah.

Setelah push, buka dashboard sebagai admin, klik tombol update sistem. Server akan mengunduh branch `main`, memverifikasi, memasang file, menaikkan versi, dan mencatat aktivitas.

## File yang tidak pernah diupdate

- `update_sistem.php`, `config/update_lib.php`, `config/update_secret.php`
- `config/koneksi.php` (kredensial DB hosting)
- `.htaccess`, `deploy.bat`, `update_manifest.json`, `update_manifest.sig`
- `uploads/`, `sql/`, `tmp_update/`, `tools/`, `.git/`, `vendor/`, `node_modules/`
- File dengan ekstensi di luar allowlist: `php`, `js`, `css`, `json`, `html`, `svg`, `png`, `jpg`, `jpeg`, `gif`, `webp`, `ico`, `woff`, `woff2`, `ttf`, `eot`, `map`.

Perubahan pada file yang diblokir harus dipasang manual di hosting. Ini sengaja, supaya kredensial dan aturan server tidak tertimpa.

## Kalau update ditolak

- `Manifest update tidak ditemukan`: push ulang setelah menjalankan `tools/make_update_manifest.php`.
- `Signature update tidak valid`: secret hosting berbeda dengan secret saat membuat manifest.
- `Hash file tidak cocok`: file diubah setelah manifest dibuat, atau line ending berubah.
- `Manifest lebih lama atau sama...`: manifest belum dibuat ulang untuk rilis baru.
- `Kode mencurigakan terdeteksi`: ada pola yang diblokir di file PHP. Periksa file tersebut; kalau memang kode sah, pola tetap harus dihindari atau fungsi pemindai disesuaikan secara sadar.
- `Update terkunci: UPDATE_SECRET belum diset`: secret belum dipasang di hosting.

## Catatan keamanan

- Jangan pernah commit `config/update_secret.php`. File ini sudah masuk `.gitignore`.
- Aktifkan 2FA pada akun GitHub `dewecorp` dan batasi collaborator repository.
- Update tetap butuh login admin dan token CSRF. Jangan bagikan akses admin.
- Kalau fitur update tidak dipakai di hosting, hapus atau rename `update_sistem.php`; updater tidak akan bisa dipanggil.
- Backup tetap dibuat oleh `deploy.bat` di luar webroot. Backup ZIP di webroot diblokir `.htaccess`.
