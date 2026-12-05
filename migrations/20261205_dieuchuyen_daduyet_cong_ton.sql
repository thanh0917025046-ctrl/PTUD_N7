-- CHẠY 1 LẦN DUY NHẤT sau khi backup CSDL qlbh7 và triển khai code mới.
--
-- Trước đây phiếu điều chuyển ở trạng thái 'Đã duyệt' CHƯA được cộng tồn vào kho nhập
-- (chỉ cộng khi bấm "Xác nhận nhập"). Từ nay phiếu 'Đã duyệt' được cộng tồn kho nhập ngay khi lập phiếu.
-- Script này cộng bù tồn kho nhập cho các phiếu 'Đã duyệt' đã tồn tại trước khi sửa.
-- KHÔNG chạy lại lần 2, nếu không tồn kho nhập sẽ bị cộng trùng.

START TRANSACTION;

INSERT INTO tonkho (MaKho, MaHang, SoLuongTon, CapNhatLuc)
SELECT p.MaKhoNhap, ct.MaHang, SUM(ct.SoLuong), CURRENT_TIMESTAMP
FROM phieudieuchuyen p
JOIN chitietdieuchuyen ct ON ct.MaPhieuDC = p.MaPhieuDC
WHERE p.TrangThai = 'Đã duyệt'
GROUP BY p.MaKhoNhap, ct.MaHang
ON DUPLICATE KEY UPDATE
    SoLuongTon = tonkho.SoLuongTon + VALUES(SoLuongTon),
    CapNhatLuc = CURRENT_TIMESTAMP;

COMMIT;
