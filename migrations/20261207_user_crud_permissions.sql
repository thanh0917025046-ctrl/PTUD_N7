CREATE TABLE IF NOT EXISTS TaiKhoanQuyen (
  MaTaiKhoan INT NOT NULL,
  Quyen VARCHAR(10) NOT NULL,
  PRIMARY KEY (MaTaiKhoan, Quyen),
  CONSTRAINT FK_TaiKhoanQuyen_TaiKhoan FOREIGN KEY (MaTaiKhoan)
    REFERENCES TaiKhoan (MaTaiKhoan) ON DELETE CASCADE,
  CONSTRAINT CK_TaiKhoanQuyen_Quyen CHECK (Quyen IN ('SELECT', 'INSERT', 'UPDATE', 'DELETE'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserve current behavior for existing accounts; admins can narrow each user's access.
INSERT IGNORE INTO TaiKhoanQuyen (MaTaiKhoan, Quyen)
SELECT MaTaiKhoan, 'SELECT' FROM TaiKhoan;
INSERT IGNORE INTO TaiKhoanQuyen (MaTaiKhoan, Quyen)
SELECT MaTaiKhoan, 'INSERT' FROM TaiKhoan;
INSERT IGNORE INTO TaiKhoanQuyen (MaTaiKhoan, Quyen)
SELECT MaTaiKhoan, 'UPDATE' FROM TaiKhoan;
INSERT IGNORE INTO TaiKhoanQuyen (MaTaiKhoan, Quyen)
SELECT MaTaiKhoan, 'DELETE' FROM TaiKhoan;
