-- UC6: Lập đơn đặt nhập hàng.
-- Chạy sau khi nhập CSDL ứng dụng vào một bản sao có tên bắt đầu bằng ptud_uc06_.
-- Chọn đúng bản sao trong phpMyAdmin trước khi chạy. Chạy trên bản sao mới để
-- các đơn do những lượt demo trước tạo ra không làm thay đổi số đang chờ nhận.
--
-- UC6-01: kho UC6-GOIY, H1, nhu cầu 100 -> tồn 50, chờ 20, gợi ý 30.
-- UC6-02: kho UC6-DUTON, H1, nhu cầu 40 -> tồn 50, chờ 0, gợi ý 0;
--          nếu vẫn nhập số lượng đặt thì phải nhập lý do.
-- UC6-08: kho UC6-THIEU, H1, nhu cầu 20, đặt 5 -> còn thiếu 5;
--          đổi số lượng đặt thành 10 -> hết cảnh báo.
-- Các ca ghi NCC01/K1/H1/H2 tiếp tục dùng các mã sẵn có trong bản sao.

SET NAMES utf8mb4;

DELIMITER $$
BEGIN NOT ATOMIC
    DECLARE owner_id INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF DATABASE() IS NULL OR LEFT(DATABASE(), 10) <> 'ptud_uc06_' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chon CSDL thu nghiem co ten bat dau bang ptud_uc06_';
    END IF;

    START TRANSACTION;

    SELECT MIN(tk.MaTaiKhoan) INTO owner_id
    FROM TaiKhoan tk JOIN NhomQuyen nq USING (MaNhomQuyen)
    WHERE nq.MaQuyen = 'CHUNPP' AND tk.TrangThai = 'Hoạt động';

    IF owner_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CSDL mau can tai khoan Chu NPP dang hoat dong';
    END IF;

    INSERT INTO Kho (MaKho, TenKho, TrangThai) VALUES
      ('UC6-GOIY', 'UC6 - Gợi ý đặt', 'Hoạt động'),
      ('UC6-DUTON', 'UC6 - Đủ tồn kho', 'Hoạt động'),
      ('UC6-THIEU', 'UC6 - Cảnh báo thiếu', 'Hoạt động')
    ON DUPLICATE KEY UPDATE TenKho = VALUES(TenKho), TrangThai = VALUES(TrangThai);

    INSERT INTO TonKho (MaKho, MaHang, SoLuongTon) VALUES
      ('UC6-GOIY', 'H1', 50),
      ('UC6-DUTON', 'H1', 50),
      ('UC6-THIEU', 'H1', 10)
    ON DUPLICATE KEY UPDATE SoLuongTon = VALUES(SoLuongTon);

    INSERT INTO DonNhapHang (
        SoDonNhap, MaNCC, MaKhoDuKien, MaChuNPP, NgayLap, LoaiDon,
        HinhThucThanhToan, ChietKhauPhanTram, ThueSuat, TongTienHang,
        TienChietKhau, TienThue, TongTien, TrangThai
    ) VALUES (
        'UC6-MAU-CHO20', 'NCC01', 'UC6-GOIY', owner_id, CURRENT_DATE, 'NP',
        'Trả nợ', 0, 0, 2000000, 0, 0, 2000000, 'Chờ nhận hàng'
    ) ON DUPLICATE KEY UPDATE SoDonNhap = VALUES(SoDonNhap);

    INSERT INTO ChiTietDonNhap (
        SoDonNhap, MaHang, NhuCau, TonKhaDung, DangChoNhan,
        SoLuongDat, GiaDuKien, ThanhTien
    ) VALUES ('UC6-MAU-CHO20', 'H1', 70, 50, 0, 20, 100000, 2000000)
    ON DUPLICATE KEY UPDATE SoDonNhap = VALUES(SoDonNhap);

    COMMIT;
END$$
DELIMITER ;
