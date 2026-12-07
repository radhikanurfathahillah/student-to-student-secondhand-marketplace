INSERT INTO categories (category_name, description, is_active)
SELECT 'Elektronik', 'Perangkat elektronik dan gadget', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Elektronik');

INSERT INTO categories (category_name, description, is_active)
SELECT 'Buku', 'Buku pelajaran, referensi, dan bacaan', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Buku');

INSERT INTO categories (category_name, description, is_active)
SELECT 'Perlengkapan Kuliah', 'Perlengkapan untuk kegiatan perkuliahan', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Perlengkapan Kuliah');

INSERT INTO categories (category_name, description, is_active)
SELECT 'Fashion', 'Pakaian, tas, dan aksesori', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Fashion');

INSERT INTO categories (category_name, description, is_active)
SELECT 'Lainnya', 'Barang lain di luar kategori utama', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Lainnya');
