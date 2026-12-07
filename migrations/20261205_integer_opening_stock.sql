-- Repair the fractional opening lot for H4 in K2 and align it with the
-- authoritative stock summary so FIFO availability matches the stock count.
START TRANSACTION;

UPDATE TonKho tk
JOIN LoHangNhap l ON l.MaKho = tk.MaKho AND l.MaHang = tk.MaHang
SET l.SoLuongNhap = ROUND(tk.SoLuongTon),
    l.SoLuongCon = ROUND(tk.SoLuongTon),
    tk.SoLuongTon = ROUND(tk.SoLuongTon)
WHERE tk.MaKho = 'K2'
  AND tk.MaHang = 'H4'
  AND l.Nguon = 'OPENING'
  AND l.SoLuongNhap = 74.98;

COMMIT;
