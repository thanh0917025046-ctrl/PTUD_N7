-- Align transfer warehouse codes with the Kho table collation used in JOINs.
ALTER TABLE phieudieuchuyen
    MODIFY MaKhoXuat VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    MODIFY MaKhoNhap VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

ALTER TABLE HangHoa
    MODIFY MaDanhMuc VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;
