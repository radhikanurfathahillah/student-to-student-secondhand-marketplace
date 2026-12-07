# Second.id — Student-to-Student Secondhand Marketplace

Aplikasi marketplace barang bekas antarmahasiswa dan alumni, dibangun menggunakan PHP, MySQL, HTML, CSS, dan JavaScript.

## Menjalankan di XAMPP

1. Ekstrak folder `Second.id` ke `C:\xampp\htdocs\Second.id`.
2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buat/pastikan database bernama `secondid_db` beserta tabel aplikasi sudah tersedia. **Paket ini belum menyertakan SQL schema lengkap**; file `database/seed-categories.sql` hanya untuk mengisi kategori awal.
4. Jika konfigurasi MySQL lokal berbeda, sesuaikan `config/database.php`. Konfigurasi bawaan XAMPP umumnya menggunakan user `root` dan password kosong.
5. Buka `http://localhost/Second.id/index.php`.

## Membuat akun Admin pertama

1. Buka `http://localhost/Second.id/setup-admin.php`.
2. Isi nama, email, dan password Admin (minimal 8 karakter).
3. Setelah akun Admin berhasil dibuat, **hapus `setup-admin.php` dari folder proyek**.
4. Login melalui halaman login dan pilih akses Admin.

## Halaman aplikasi

- `index.php` — homepage dan katalog produk.
- `login.php`, `register.php`, `logout.php` — autentikasi pengguna.
- `product-detail.php` — detail dan pelaporan produk.
- `upload.php` — unggah produk.
- `my-items.php` — pengelolaan produk milik pengguna.
- `profile.php` — profil, keamanan akun, dan pengajuan perubahan status.
- `admin.php` — dashboard administrasi.
- `admin-action.php`, `category-action.php` — pemrosesan tindakan Admin.

## Struktur folder penting

- `config/` — konfigurasi koneksi database.
- `includes/` — helper autentikasi, sesi, dan navigasi mobile.
- `database/` — skrip SQL pendukung (seed kategori; bukan schema lengkap).
- `uploads/` — lokasi penyimpanan dokumen verifikasi dan foto produk. Folder disertakan dalam keadaan kosong untuk mencegah dokumen/foto uji ikut terdistribusi.
- `css/`, `js/` — aset stylesheet dan JavaScript.

## Catatan keamanan dan operasional

- Jalankan aplikasi melalui Apache/XAMPP; jangan membuka PHP melalui `file://` atau Live Server.
- Setelah setup Admin pertama, hapus `setup-admin.php`.
- Sebelum deployment publik, gunakan HTTPS, password database yang kuat, backup database/file upload, dan konfigurasi server yang aman.
- Jangan membagikan isi `uploads/` karena dapat berisi dokumen identitas dan foto milik pengguna.
- File HTML statis prototype lama tidak disertakan; halaman aktif menggunakan PHP.

## Status pemeriksaan

- Pemeriksaan sintaks seluruh file PHP dan JavaScript dalam paket telah berhasil.
- Pengujian fungsional pada XAMPP dilakukan oleh pengguna; lihat `TESTING-CHECKLIST.md` untuk rangkuman hasil yang dilaporkan.
- Pengujian koneksi database secara langsung tidak dijalankan dari lingkungan penyusunan paket ini.

## Kontribusi

- Athirah Shabrina Arianto - Product Detail & Product Upload
- Muhammad Achiles Wajdi Alfano - Register & My Profile
- Radhika Nur Fathahillah - Login, Homepage, Database
- Indira Alifa Zaskia Baskoro - Admin Dashboard & Integration
- Ifsan Kurniansyah Ramadhan - My Items & Components
