-- Keep the stock journal product code compatible with HangHoa.MaHang in report joins.
ALTER TABLE NhatKyTonKho
    MODIFY MaHang VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL;
