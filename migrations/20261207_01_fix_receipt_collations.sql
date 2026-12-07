-- Align the join columns with their matching parent tables to avoid mixed collations.
ALTER TABLE ChiTietDonNhap
    MODIFY SoDonNhap VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

ALTER TABLE ChiTietPhieuNhap
    MODIFY MaPhieuNhap VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;
