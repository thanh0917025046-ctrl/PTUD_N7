-- Preserve legacy limits and leave salary unset for existing employees.
ALTER TABLE NhanVien
    MODIFY COLUMN HanMuc DECIMAL(18,2) UNSIGNED NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS LuongCoBan DECIMAL(18,2) UNSIGNED NULL AFTER DiaChi;
