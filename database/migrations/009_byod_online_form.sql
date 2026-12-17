-- Borang BYOD dalam talian: intern isi medan borang dan tanda persetujuan + undang-undang.
-- Medan borang (byod_settings.fields, JSON) serta tajuk, arahan, syarat persetujuan dan
-- undang-undang boleh diedit oleh Super Admin / Admin Sumber Manusia.
-- Jawapan disimpan dalam byod_forms.answers bersama salinan definisi medan (fields_json)
-- dan teks yang dipersetujui, supaya borang yang dihantar tidak berubah bila borang diedit.

ALTER TABLE byod_forms
    MODIFY template_path VARCHAR(255) NULL,
    MODIFY template_name VARCHAR(200) NULL,
    ADD COLUMN full_name    VARCHAR(150) NULL AFTER status,
    ADD COLUMN answers      JSON NULL AFTER full_name,
    ADD COLUMN fields_json  JSON NULL AFTER answers,
    ADD COLUMN form_title   VARCHAR(200) NULL AFTER fields_json,
    ADD COLUMN consent_text TEXT NULL AFTER form_title,
    ADD COLUMN law_text     TEXT NULL AFTER consent_text;

CREATE TABLE byod_settings (
    skey        VARCHAR(40) PRIMARY KEY,
    svalue      TEXT NOT NULL,
    updated_by  INT UNSIGNED NULL,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_byodset_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO byod_settings (skey, svalue) VALUES
('title', 'Borang Permohonan Penggunaan Peranti Peribadi (BYOD)'),
('intro', 'Borang ini perlu dilengkapkan oleh pelajar latihan industri yang ingin menggunakan peranti peribadi semasa tempoh latihan di Majlis Bandaraya Alor Setar.\n*Permohonan ini tidak terpakai bagi penggunaan telefon bimbit peribadi.'),
('consent', 'Saya memahami bahawa saya bertanggungjawab ke atas penjagaan dan keselamatan peranti saya dan sebarang data MBAS yang disimpan di dalamnya.\nSaya bersetuju untuk melaporkan sebarang kehilangan data atau kerosakan kepada Bahagian Teknologi Maklumat dengan segera.'),
('law', 'Akta Rahsia Rasmi 1972 [Akta 88]: maklumat rasmi tidak boleh didedahkan kepada pihak yang tidak berkenaan.\nAkta Jenayah Komputer 1997 [Akta 563]: capaian tanpa kebenaran ke atas sistem atau bahan komputer adalah satu kesalahan.\nDasar Keselamatan ICT organisasi: semua pengguna wajib mematuhi dasar dan peraturan keselamatan ICT yang berkuat kuasa.\nPelanggaran mana-mana akta atau peraturan di atas boleh menyebabkan tindakan undang-undang dan latihan industri ditamatkan.'),
('fields', '[{"key":"full_name","section":"Maklumat Pemohon","label":"Nama","type":"text","required":true,"placeholder":"","upper":true,"options":[]},{"key":"position","section":"Maklumat Pemohon","label":"Jawatan","type":"text","required":true,"placeholder":"cth: PELAJAR LATIHAN INDUSTRI","upper":true,"options":[]},{"key":"department","section":"Maklumat Pemohon","label":"Bahagian","type":"text","required":true,"placeholder":"cth: TEKNOLOGI MAKLUMAT","upper":true,"options":[]},{"key":"phone","section":"Maklumat Pemohon","label":"No. telefon","type":"text","required":true,"placeholder":"cth: 012-3456789","upper":false,"options":[]},{"key":"email","section":"Maklumat Pemohon","label":"Emel","type":"text","required":true,"placeholder":"cth: nama@contoh.com","upper":false,"options":[]},{"key":"device_type","section":"Maklumat Peranti","label":"Jenis peranti","type":"select","required":true,"placeholder":"","upper":false,"options":["Komputer riba (laptop)","Tablet","Lain-lain"]},{"key":"laptop_brand","section":"Maklumat Peranti","label":"Jenama","type":"text","required":true,"placeholder":"cth: DELL","upper":true,"options":[]},{"key":"laptop_model","section":"Maklumat Peranti","label":"Model","type":"text","required":true,"placeholder":"cth: LATITUDE 5440","upper":true,"options":[]},{"key":"laptop_serial","section":"Maklumat Peranti","label":"No. siri","type":"text","required":true,"placeholder":"cth: 5CD1234XYZ","upper":true,"options":[]},{"key":"laptop_os","section":"Maklumat Peranti","label":"Sistem pengoperasian (OS)","type":"text","required":true,"placeholder":"cth: WINDOWS 11 PRO","upper":true,"options":[]},{"key":"intern_start","section":"Maklumat Peranti","label":"Tempoh penggunaan: dari","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"key":"intern_end","section":"Maklumat Peranti","label":"Tempoh penggunaan: hingga","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"key":"purpose","section":"Tujuan","label":"Tujuan penggunaan peranti","type":"textarea","required":true,"placeholder":"cth: Digunakan untuk tugasan latihan industri di Bahagian Teknologi Maklumat.","upper":false,"options":[]},{"key":"sec_auth","section":"Kawalan Keselamatan","label":"Pengesahan peranti (cth.: kata laluan, biometrik, dll.)","type":"select","required":true,"placeholder":"","upper":false,"options":["Ada","Tiada"]},{"key":"sec_antivirus","section":"Kawalan Keselamatan","label":"Perisian antivirus / perlindungan malware","type":"select","required":true,"placeholder":"","upper":false,"options":["Ada","Tiada"]},{"key":"sec_lost","section":"Kawalan Keselamatan","label":"Pengurusan peranti hilang / dicuri (cth.: Find My Device app)","type":"select","required":true,"placeholder":"","upper":false,"options":["Ada","Tiada"]}]');
