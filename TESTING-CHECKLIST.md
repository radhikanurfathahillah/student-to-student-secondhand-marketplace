# Second.id — Ringkasan Pengujian Fungsional

Dokumen ini merangkum hasil pengujian manual yang dikonfirmasi pengguna pada instalasi XAMPP lokal. Ini bukan hasil pengujian otomatis atau audit keamanan independen.

| No. | Area pengujian | Hasil yang dikonfirmasi |
|---:|---|---|
| 1 | Registrasi mahasiswa dan unggah KTM | Berhasil; status pending dan dokumen tampil di Admin |
| 2 | Persetujuan verifikasi mahasiswa | Berhasil; status berubah menjadi verified |
| 3 | Penolakan verifikasi mahasiswa | Berhasil; status dan alasan penolakan sesuai |
| 4 | Hak akses Alumni | Berhasil; dapat melihat dan menjual, tidak dapat menghubungi penjual |
| 5 | Upload produk | Berhasil; produk baru berstatus pending |
| 6 | Persetujuan moderasi produk | Berhasil; produk approved tampil di katalog |
| 7 | Penolakan dan pengajuan ulang produk | Berhasil; alasan tampil dan pengajuan ulang kembali pending |
| 8 | My Items | Berhasil; edit, tandai terjual, soft delete, dan pembatasan kepemilikan |
| 9 | Pelaporan produk | Berhasil; laporan tampil dan status dapat diproses Admin |
| 10 | Manajemen kategori | Berhasil; tambah, nonaktifkan, dan penyaringan kategori |
| 11 | Pemeriksaan akhir | Pengguna mengonfirmasi logout, pembatasan akses, validasi upload, pembatasan Admin, dan persistensi data berjalan sesuai harapan |

## Pemeriksaan teknis paket

- PHP: seluruh file `.php` lolos `php -l`.
- JavaScript: seluruh file `.js` lolos `node --check`.
- Catatan: hasil di atas tidak menggantikan pengujian ulang setelah proyek dipindahkan ke komputer/server lain.
