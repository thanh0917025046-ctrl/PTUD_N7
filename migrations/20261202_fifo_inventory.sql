-- Run once against the qlbh7 database after backing up the database.
ALTER TABLE DonBanHang
    ADD COLUMN MaKho VARCHAR(20) NULL AFTER MaNhanVien,
    ADD KEY IDX_DonBan_MaKho (MaKho),
    ADD CONSTRAINT FK_DonBan_Kho FOREIGN KEY (MaKho) REFERENCES Kho(MaKho);

CREATE TABLE LoHangNhap (
    MaLo BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaKho VARCHAR(20) NOT NULL,
    MaHang VARCHAR(20) NOT NULL,
    MaPhieuNhap VARCHAR(20) NULL,
    NgayNhap DATE NOT NULL,
    SoLuongNhap DECIMAL(18,2) NOT NULL,
    SoLuongCon DECIMAL(18,2) NOT NULL,
    Nguon VARCHAR(20) NOT NULL DEFAULT 'RECEIPT',
    PRIMARY KEY (MaLo),
    UNIQUE KEY UQ_LoHang_Phieu_Kho_Hang (MaPhieuNhap, MaKho, MaHang),
    KEY IDX_LoHang_FIFO (MaKho, MaHang, SoLuongCon, NgayNhap, MaLo),
    CONSTRAINT FK_LoHang_Kho FOREIGN KEY (MaKho) REFERENCES Kho(MaKho),
    CONSTRAINT FK_LoHang_Hang FOREIGN KEY (MaHang) REFERENCES HangHoa(MaHang),
    CONSTRAINT FK_LoHang_Phieu FOREIGN KEY (MaPhieuNhap) REFERENCES PhieuNhapKho(MaPhieuNhap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE XuatKhoLo (
    SoDonHang VARCHAR(20) NOT NULL,
    MaHang VARCHAR(20) NOT NULL,
    MaLo BIGINT UNSIGNED NOT NULL,
    SoLuong DECIMAL(18,2) NOT NULL,
    PRIMARY KEY (SoDonHang, MaHang, MaLo),
    KEY IDX_XuatKhoLo_MaLo (MaLo),
    CONSTRAINT FK_XuatKhoLo_Don FOREIGN KEY (SoDonHang) REFERENCES DonBanHang(SoDonHang) ON DELETE CASCADE,
    CONSTRAINT FK_XuatKhoLo_Lo FOREIGN KEY (MaLo) REFERENCES LoHangNhap(MaLo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Keep existing receipt batches, then classify any remaining unassigned stock as opening stock.
INSERT INTO LoHangNhap (MaKho, MaHang, MaPhieuNhap, NgayNhap, SoLuongNhap, SoLuongCon, Nguon)
SELECT ct.MaKho, ct.MaHang, ct.MaPhieuNhap, pn.NgayLap, ct.SoLuongNhap, ct.SoLuongNhap, 'RECEIPT'
FROM ChiTietPhieuNhap ct
JOIN PhieuNhapKho pn ON pn.MaPhieuNhap = ct.MaPhieuNhap
LEFT JOIN LoHangNhap l ON l.MaPhieuNhap=ct.MaPhieuNhap AND l.MaKho=ct.MaKho AND l.MaHang=ct.MaHang
WHERE pn.TrangThai NOT LIKE '%h%' AND l.MaLo IS NULL;

INSERT INTO LoHangNhap (MaKho, MaHang, MaPhieuNhap, NgayNhap, SoLuongNhap, SoLuongCon, Nguon)
SELECT t.MaKho, t.MaHang, NULL, '1900-01-01',
       GREATEST(t.SoLuongTon - COALESCE(r.SoLuongDaNhap, 0), 0),
       GREATEST(t.SoLuongTon - COALESCE(r.SoLuongDaNhap, 0), 0), 'OPENING'
FROM TonKho t
LEFT JOIN LoHangNhap existing ON existing.MaPhieuNhap IS NULL AND existing.MaKho=t.MaKho AND existing.MaHang=t.MaHang AND existing.Nguon='OPENING'
LEFT JOIN (
    SELECT ct.MaKho, ct.MaHang, SUM(ct.SoLuongNhap) AS SoLuongDaNhap
    FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.MaPhieuNhap=ct.MaPhieuNhap
    WHERE pn.TrangThai NOT LIKE '%h%'
    GROUP BY ct.MaKho, ct.MaHang
) r ON r.MaKho=t.MaKho AND r.MaHang=t.MaHang
WHERE GREATEST(t.SoLuongTon - COALESCE(r.SoLuongDaNhap, 0), 0) > 0
  AND existing.MaLo IS NULL;
