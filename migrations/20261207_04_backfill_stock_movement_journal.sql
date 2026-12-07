-- Rebuild historical inventory movements from approved receipts and transfers.
-- Run once. It recalculates opening rows so report closing stock stays unchanged.
CREATE TEMPORARY TABLE StockMovementBackfill (
    MaKho VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    MaHang VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
    BienDong DECIMAL(18,2) NOT NULL,
    PRIMARY KEY (MaKho, MaHang)
);

INSERT INTO StockMovementBackfill (MaKho, MaHang, BienDong)
SELECT MaKho, MaHang, SUM(BienDong)
FROM (
    SELECT ct.MaKho COLLATE utf8mb4_unicode_ci AS MaKho,
           ct.MaHang COLLATE utf8mb4_general_ci AS MaHang,
           ct.SoLuongNhap + COALESCE(ct.SlProm, 0) AS BienDong
    FROM PhieuNhapKho pn
    JOIN ChiTietPhieuNhap ct ON ct.MaPhieuNhap = pn.MaPhieuNhap
    WHERE HEX(pn.TrangThai) = 'C490C3A320647579E1BB8774'

    UNION ALL

    SELECT p.MaKhoNhap COLLATE utf8mb4_unicode_ci,
           ct.MaHang COLLATE utf8mb4_general_ci,
           ct.SoLuong
    FROM phieudieuchuyen p
    JOIN chitietdieuchuyen ct ON ct.MaPhieuDC = p.MaPhieuDC
    WHERE HEX(p.TrangThai) = 'C490C3A320647579E1BB8774'

    UNION ALL

    SELECT p.MaKhoXuat COLLATE utf8mb4_unicode_ci,
           ct.MaHang COLLATE utf8mb4_general_ci,
           -ct.SoLuong
    FROM phieudieuchuyen p
    JOIN chitietdieuchuyen ct ON ct.MaPhieuDC = p.MaPhieuDC
    WHERE HEX(p.TrangThai) = 'C490C3A320647579E1BB8774'
) AS movements
GROUP BY MaKho, MaHang;

SET @stockStartDate = DATE_SUB((
    SELECT MIN(MovementDate)
    FROM (
        SELECT pn.NgayLap AS MovementDate
        FROM PhieuNhapKho pn
        WHERE HEX(pn.TrangThai) = 'C490C3A320647579E1BB8774'
        UNION ALL
        SELECT p.NgayDieuChuyen
        FROM phieudieuchuyen p
        WHERE HEX(p.TrangThai) = 'C490C3A320647579E1BB8774'
    ) AS dates
), INTERVAL 1 DAY);

START TRANSACTION;

UPDATE NhatKyTonKho j
JOIN TonKho t ON t.MaKho COLLATE utf8mb4_unicode_ci = j.MaKho
             AND t.MaHang = j.MaHang
LEFT JOIN StockMovementBackfill m ON m.MaKho = j.MaKho AND m.MaHang = j.MaHang
SET j.NgayGhiNhan = @stockStartDate,
    j.BienDong = t.SoLuongTon - COALESCE(m.BienDong, 0)
WHERE j.KhoiTao = TRUE;

UPDATE MocTonKho SET NgayKhoiTao = @stockStartDate;

INSERT INTO NhatKyTonKho (MaKho, MaHang, NgayGhiNhan, BienDong, KhoiTao)
SELECT ct.MaKho, ct.MaHang, pn.NgayLap, ct.SoLuongNhap + COALESCE(ct.SlProm, 0), FALSE
FROM PhieuNhapKho pn
JOIN ChiTietPhieuNhap ct ON ct.MaPhieuNhap = pn.MaPhieuNhap
WHERE HEX(pn.TrangThai) = 'C490C3A320647579E1BB8774'
  AND ct.SoLuongNhap + COALESCE(ct.SlProm, 0) <> 0;

INSERT INTO NhatKyTonKho (MaKho, MaHang, NgayGhiNhan, BienDong, KhoiTao)
SELECT p.MaKhoNhap, ct.MaHang, p.NgayDieuChuyen, ct.SoLuong, FALSE
FROM phieudieuchuyen p
JOIN chitietdieuchuyen ct ON ct.MaPhieuDC = p.MaPhieuDC
WHERE HEX(p.TrangThai) = 'C490C3A320647579E1BB8774'
  AND ct.SoLuong <> 0;

INSERT INTO NhatKyTonKho (MaKho, MaHang, NgayGhiNhan, BienDong, KhoiTao)
SELECT p.MaKhoXuat, ct.MaHang, p.NgayDieuChuyen, -ct.SoLuong, FALSE
FROM phieudieuchuyen p
JOIN chitietdieuchuyen ct ON ct.MaPhieuDC = p.MaPhieuDC
WHERE HEX(p.TrangThai) = 'C490C3A320647579E1BB8774'
  AND ct.SoLuong <> 0;

COMMIT;
DROP TEMPORARY TABLE StockMovementBackfill;
