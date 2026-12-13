-- Simpan bahasa pilihan setiap pengguna (ms / en). NULL = ikut pilihan pelayar/kuki.
ALTER TABLE users ADD COLUMN locale VARCHAR(5) NULL AFTER status;
