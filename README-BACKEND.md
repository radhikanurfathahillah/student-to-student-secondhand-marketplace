# Second.id — Integrasi Backend Awal

## Yang sudah ditambahkan
- `config/database.php`: koneksi PHP ke database MySQL `secondid_db`.
- `login.php`: login pengguna dan admin dengan `password_verify()` serta session.
- `register.php`: registrasi mahasiswa/alumni, hash password, dan upload dokumen verifikasi.
- `logout.php`: mengakhiri session.
- `includes/session.php` dan `includes/auth.php`: helper session dan pemeriksaan akses.
- `uploads/verifications/`: tempat penyimpanan dokumen verifikasi (database hanya menyimpan path).

## Cara menjalankan
1. Salin folder `Second.id` ke `C:\xampp\htdocs\`.
2. Pastikan Apache dan MySQL berjalan di XAMPP.
3. Pastikan database `secondid_db` dan tabel `users` serta `user_verifications` sudah dibuat sesuai rancangan.
4. Periksa `config/database.php`. Default XAMPP: user `root`, password kosong.
5. Buka `http://localhost/Second.id/register.php` untuk mendaftar.
6. Setelah mendaftar, masuk melalui `http://localhost/Second.id/login.php`.

## Catatan penting
- Login admin memerlukan baris akun dengan `account_type='admin'` di tabel `users`, dan password yang disimpan harus berupa hasil `password_hash()`, bukan password teks biasa.
- Registrasi membuat akun berstatus `pending` dan mencatat dokumen di `user_verifications`.
- Pengguna tetap dapat login saat menunggu verifikasi; fitur khusus mahasiswa aktif harus dibatasi berdasarkan status verifikasi di backend.
- Halaman utama aplikasi menggunakan PHP dan mengambil data dari MySQL.
- Pastikan folder `uploads` tidak mengizinkan eksekusi PHP. `.htaccess` sudah disertakan untuk Apache.

## Integrasi katalog dan detail produk
- `index.php` menampilkan kategori aktif dan produk berstatus `approved` dari MySQL.
- `product-detail.php?id=...` menampilkan detail produk serta foto dari `product_images`.
- Tombol kontak hanya tersedia bagi mahasiswa dengan status verifikasi `verified`; alumni tidak dapat membeli/menghubungi penjual.
- Form laporan produk menyimpan laporan ke tabel `reports`.
- Setelah login, pengguna diarahkan ke `index.php`.

Catatan: kategori harus sudah diisi di tabel `categories`, dan produk hanya tampil setelah statusnya `approved`.

## Mengisi kategori awal
Buka phpMyAdmin → pilih `secondid_db` → tab SQL → jalankan isi file `database/seed-categories.sql`. Perintah ini menambahkan kategori hanya jika nama kategori tersebut belum ada.

## Upload Produk (PHP + MySQL)
- Buka `upload.php` setelah login menggunakan akun student/alumni yang sudah berstatus `verified`.
- Form mengirim data dengan `POST` dan `multipart/form-data`.
- Maksimal 5 foto JPG/PNG, masing-masing maksimal 5 MB. Server memeriksa ulang MIME dan file gambar.
- Produk baru otomatis tersimpan dengan status `pending`; foto masuk ke `uploads/products/` dan path-nya disimpan di `product_images`.
- Admin harus menyetujui produk sebelum tampil di katalog.
- Jika akun masih `pending`, selesaikan verifikasi akun terlebih dahulu.

## Admin Dashboard dan Approval
- Buka `setup-admin.php` satu kali untuk membuat akun admin pertama (nama, email, password minimal 8 karakter).
- Setelah akun berhasil dibuat, **hapus `setup-admin.php` dari folder proyek**.
- Login melalui tab Admin di `login.php`; admin diarahkan ke `admin.php`.
- Bagian Verifikasi Akun menampilkan akun pending dan dokumen KTM/ijazah/surat alumni. Admin dapat menyetujui atau menolak (alasan penolakan wajib).
- Bagian Moderasi Produk menampilkan produk pending. Admin dapat membuka detail/foto, menyetujui atau menolak dengan alasan.
- Keputusan disimpan ke `users`, `user_verifications`, `products`, `product_moderation`, dan `admin_logs`.
- Setelah akun disetujui, pengguna perlu keluar lalu masuk kembali agar status verifikasi terbaru terbaca oleh session.

## My Items (Barang Saya)
- Buka `my-items.php` setelah login sebagai student atau alumni.
- Halaman menampilkan produk milik akun yang sedang login, termasuk status pending, approved (Tayang), rejected, sold, dan deleted.
- Produk rejected menampilkan alasan penolakan admin dari kolom `admin_note`.
- Produk pending/approved/rejected dapat diedit. Setelah diedit, status otomatis kembali menjadi `pending` agar diperiksa admin lagi.
- Produk approved dapat ditandai terjual.
- Produk pending/approved/rejected dapat dihapus menggunakan soft delete (status `deleted`), sehingga record database tetap tersimpan.
- Semua perubahan memeriksa kepemilikan produk dan token CSRF di sisi server.

## Profil Pengguna
- Halaman profil dinamis: `profile.php` (wajib login; admin diarahkan ke dashboard).
- Data profil dibaca dan diperbarui dari tabel `users`; NIM dan jenis akun tidak dapat diedit langsung.
- Pengguna dapat mengganti password dengan verifikasi password lama (`password_verify`) dan penyimpanan hash baru (`password_hash`).
- Dokumen verifikasi terakhir ditampilkan dari `user_verifications`.
- Pengajuan perubahan status disimpan ke `status_change_requests` dengan dokumen di `uploads/status-requests/` (PDF/JPG/PNG, maks. 5 MB).
- Pengajuan status tersimpan sebagai pending; proses persetujuannya perlu ditangani admin.


## Persetujuan Perubahan Status Pengguna
- Pengajuan dari halaman `profile.php` muncul di dashboard `admin.php` pada bagian Perubahan Status.
- Admin dapat membuka dokumen pendukung melalui `admin-status-document.php`, lalu menyetujui atau menolak pengajuan.
- Jika disetujui, `users.account_type` diperbarui menjadi status yang diajukan dan `verification_status` tetap `verified`. Jika ditolak, jenis akun tidak berubah dan alasan penolakan disimpan.
- Semua keputusan dicatat pada `status_change_requests` dan `admin_logs`. Pengguna perlu logout lalu login kembali setelah pengajuan disetujui agar session memuat jenis akun terbaru.

## Pengelolaan Laporan Produk oleh Admin
- Pengguna yang sudah login dapat melaporkan produk dari halaman detail produk.
- Pengguna tidak dapat melaporkan produk miliknya sendiri atau mengirim laporan aktif berulang untuk produk yang sama.
- Form laporan memakai token CSRF dan alasan laporan dibatasi maksimal 1.000 karakter.
- Admin membuka `admin.php` → Laporan Produk untuk mengubah status menjadi Ditinjau, Selesai, atau Ditolak, serta memberi catatan.
- Perubahan status laporan dicatat ke `admin_logs` dan kolom pemeriksaan pada tabel `reports`.

## Pengelolaan Kategori Produk oleh Admin
- Admin membuka `admin.php` → Kategori Produk.
- Admin dapat menambah kategori, mengubah nama/deskripsi, serta mengaktifkan atau menonaktifkan kategori.
- Kategori tidak dihapus permanen agar relasi produk lama tetap aman.
- Kategori nonaktif tidak muncul pada katalog maupun pilihan kategori saat upload produk.
- Semua perubahan kategori dicatat ke `admin_logs`.

## Checklist Pengujian Integrasi Manual
Lakukan pengujian berikut setelah folder proyek dipasang di `C:\\xampp\\htdocs\\Second.id` dan database `secondid_db` aktif:
1. Login sebagai mahasiswa terverifikasi: buka katalog, detail produk, hubungi penjual lain, laporkan produk lain, upload produk, dan buka Barang Saya serta Profil.
2. Pastikan mahasiswa tidak dapat menghubungi dirinya sendiri dan tidak dapat melaporkan produk miliknya sendiri.
3. Login sebagai alumni: pastikan dapat upload dan mengelola produk sendiri, tetapi tidak dapat menghubungi penjual untuk membeli.
4. Login sebagai admin: verifikasi akun, moderasi produk, tinjau laporan, tambah/edit/nonaktifkan kategori, dan periksa Aktivitas Admin.
5. Pastikan kategori nonaktif hilang dari katalog dan form upload, sedangkan produk lama tetap tersimpan.
6. Coba akses `admin.php` sebagai mahasiswa/alumni; akses harus diarahkan kembali ke homepage.
7. Uji tampilan pada lebar desktop dan ponsel.

Catatan: pemeriksaan sintaks PHP dan JavaScript telah dilakukan secara lokal. Pengujian alur browser dan transaksi database tetap perlu dijalankan di XAMPP karena lingkungan ini tidak terhubung ke database lokal pengguna.
