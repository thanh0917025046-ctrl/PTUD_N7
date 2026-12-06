-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
<<<<<<< HEAD
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 07:11 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12
=======
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th10 26, 2026 lúc 04:48 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12
>>>>>>> 3eae421 (update thu kho (xuat))

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
<<<<<<< HEAD
-- Database: `qlbh7`
=======
-- Cơ sở dữ liệu: `qlbh7`
>>>>>>> 3eae421 (update thu kho (xuat))
--

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `chitietdieuchuyen`
=======
-- Cấu trúc bảng cho bảng `chitietdieuchuyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `chitietdieuchuyen` (
  `MaPhieuDC` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `SoLuong` decimal(18,2) NOT NULL,
  `DonGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ThanhTien` decimal(18,2) NOT NULL DEFAULT 0.00
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitietdieuchuyen`
--

INSERT INTO `chitietdieuchuyen` (`MaPhieuDC`, `MaHang`, `SoLuong`, `DonGia`, `ThanhTien`) VALUES
('DC000001', 'H1', 5.00, 4000000.00, 20000000.00);
=======
) ;
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `chitietdonban`
=======
-- Cấu trúc bảng cho bảng `chitietdonban`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `chitietdonban` (
  `SoDonHang` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `SoLuong` int(11) NOT NULL,
  `DonGia` decimal(18,2) NOT NULL,
  `ChietKhauPhanTram` decimal(5,2) NOT NULL DEFAULT 0.00,
  `TienChietKhau` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ThueSuat` decimal(5,2) NOT NULL DEFAULT 0.00,
  `TienThue` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ThanhTien` decimal(18,2) NOT NULL
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitietdonban`
--

INSERT INTO `chitietdonban` (`SoDonHang`, `MaHang`, `SoLuong`, `DonGia`, `ChietKhauPhanTram`, `TienChietKhau`, `ThueSuat`, `TienThue`, `ThanhTien`) VALUES
('DH000001', 'H3', 1, 550000.00, 0.00, 0.00, 8.00, 43560.00, 588060.00),
('DH000002', 'H3', 1, 550000.00, 0.00, 0.00, 8.00, 44000.00, 594000.00),
('DH000002', 'H4', 1, 250000.00, 0.00, 0.00, 12.00, 30000.00, 280000.00),
('DH000002', 'H5', 4, 1550000.00, 0.00, 0.00, 10.00, 620000.00, 6820000.00),
('DH000003', 'H1', 1, 4500000.00, 0.00, 0.00, 10.00, 450000.00, 4950000.00),
('DH000003', 'H4', 3, 230000.00, 0.00, 0.00, 10.00, 69000.00, 759000.00),
('DH000004', 'H3', 1, 550000.00, 0.00, 0.00, 8.00, 44000.00, 594000.00),
('DH000005', 'H3', 1, 550000.00, 0.00, 0.00, 8.00, 44000.00, 594000.00);
=======
) ;

--
-- Đang đổ dữ liệu cho bảng `chitietdonban`
--

INSERT INTO `chitietdonban` (`SoDonHang`, `MaHang`, `SoLuong`, `DonGia`, `ChietKhauPhanTram`, `TienChietKhau`, `ThueSuat`, `TienThue`, `ThanhTien`) VALUES
('DH000001', 'H3', 1, 550000.00, 0.00, 0.00, 8.00, 43560.00, 588060.00);
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `chitietdonnhap`
=======
-- Cấu trúc bảng cho bảng `chitietdonnhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `chitietdonnhap` (
  `SoDonNhap` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `NhuCau` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TonKhaDung` decimal(18,2) NOT NULL DEFAULT 0.00,
  `DangChoNhan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `SoLuongDat` decimal(18,2) NOT NULL,
  `GiaDuKien` decimal(18,2) NOT NULL,
  `ThanhTien` decimal(18,2) NOT NULL
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitietdonnhap`
=======
) ;

--
-- Đang đổ dữ liệu cho bảng `chitietdonnhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `chitietdonnhap` (`SoDonNhap`, `MaHang`, `NhuCau`, `TonKhaDung`, `DangChoNhan`, `SoLuongDat`, `GiaDuKien`, `ThanhTien`) VALUES
('DN000001', 'H1', 100.00, 50.00, 0.00, 11.00, 400000.00, 4400000.00),
('DN000001', 'H2', 120.00, 100.00, 0.00, 10.00, 250000.00, 2500000.00),
('DN000002', 'H4', 80.00, 35.00, 0.00, 20.00, 200000.00, 4000000.00),
('DN000002', 'H6', 60.00, 30.00, 0.00, 20.00, 150000.00, 3000000.00),
<<<<<<< HEAD
('DN000003', 'H3', 100.00, 20.00, 0.00, 20.00, 480000.00, 9600000.00),
('DN000004', 'H3', 100.00, 38.00, 2.00, 20.00, 480000.00, 9600000.00),
('DN000005', 'H3', 100.00, 15.00, 0.00, 30.00, 480000.00, 14400000.00),
('DN000006', 'H1', 100.00, 10.00, 0.00, 20.00, 4000000.00, 80000000.00),
('DN000006', 'H2', 100.00, 30.00, 0.00, 20.00, 250000.00, 5000000.00),
('DN000006', 'H3', 100.00, 15.00, 30.00, 1.00, 480000.00, 480000.00),
('DN000007', 'H4', 100.00, 74.98, 0.00, 25.00, 200000.00, 5000000.00),
('DN000007', 'H5', 100.00, 10.00, 0.00, 90.00, 1400000.00, 126000000.00),
('DN000008', 'H3', 100.00, 15.00, 31.00, 100.00, 480000.00, 48000000.00),
('DN000008', 'H5', 100.00, 8.00, 0.00, 90.00, 1400000.00, 126000000.00);
=======
('DN000003', 'H3', 100.00, 20.00, 0.00, 20.00, 480000.00, 9600000.00);
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `chitietphieunhap`
=======
-- Cấu trúc bảng cho bảng `chitietphieunhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `chitietphieunhap` (
  `MaPhieuNhap` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `SoLuongNhap` decimal(18,2) NOT NULL,
  `GiaNhap` decimal(18,2) NOT NULL,
  `MaKho` varchar(20) NOT NULL,
  `SlProm` decimal(18,2) NOT NULL DEFAULT 0.00,
  `AmtProm` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TaxAmt` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ThanhTien` decimal(18,2) NOT NULL
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitietphieunhap`
--

INSERT INTO `chitietphieunhap` (`MaPhieuNhap`, `MaHang`, `SoLuongNhap`, `GiaNhap`, `MaKho`, `SlProm`, `AmtProm`, `TaxAmt`, `ThanhTien`) VALUES
('PN-261028-001', 'H3', 8.00, 480000.00, 'K2', 0.00, 0.00, 0.00, 3840000.00),
('PN-261028-002', 'H3', 10.00, 480000.00, 'K2', 0.00, 0.00, 0.00, 4800000.00),
('PN-261028-003', 'H3', 11.00, 480000.00, 'K2', 2.00, 0.00, 0.00, 5280000.00),
('PN-261029-001', 'H3', 50.00, 480000.00, 'K3', 0.00, 0.00, 0.00, 24000000.00),
('PN-261029-001', 'H5', 1.00, 1400000.00, 'K3', 0.00, 0.00, 0.00, 1400000.00),
('PN-261029-002', 'H3', 50.00, 480000.00, 'K3', 0.00, 0.00, 0.00, 24000000.00),
('PN-261029-002', 'H5', 89.00, 1400000.00, 'K3', 0.00, 0.00, 0.00, 124600000.00);
=======
) ;
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `danhmuchang`
=======
-- Cấu trúc bảng cho bảng `danhmuchang`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `danhmuchang` (
  `MaDanhMuc` varchar(20) NOT NULL,
  `ChungLoai` varchar(120) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `TrangThai` enum('Hoạt động','Ngừng hoạt động') NOT NULL DEFAULT 'Hoạt động',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `danhmuchang`
=======
-- Đang đổ dữ liệu cho bảng `danhmuchang`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `danhmuchang` (`MaDanhMuc`, `ChungLoai`, `MoTa`, `TrangThai`, `NgayTao`) VALUES
('DM001', 'Sữa bột', 'Các sản phẩm sữa bột dinh dưỡng', 'Hoạt động', '2026-10-26 16:24:31'),
('DM002', 'Sữa nước', 'Sữa tươi và sữa tiệt trùng', 'Hoạt động', '2026-10-26 16:24:31'),
('DM003', 'Bánh kẹo', 'Bánh quy và sản phẩm ăn nhẹ', 'Hoạt động', '2026-10-26 16:24:31'),
('DM004', 'Nước giải khát', 'Nước tăng lực, trà đóng chai', 'Hoạt động', '2026-10-26 16:24:31'),
<<<<<<< HEAD
('DM005', 'Ngũ cốc', 'Ngũ cốc dinh dưỡng', 'Hoạt động', '2026-10-26 16:24:31'),
('DM006', 'G7', 'cafe', 'Hoạt động', '2026-10-29 08:24:21'),
('DM05', 'Cafe', 'Cafe sua', 'Hoạt động', '2026-10-29 08:23:35');
=======
('DM005', 'Ngũ cốc', 'Ngũ cốc dinh dưỡng', 'Hoạt động', '2026-10-26 16:24:31');
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `donbanhang`
=======
-- Cấu trúc bảng cho bảng `donbanhang`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `donbanhang` (
  `SoDonHang` varchar(20) NOT NULL,
  `MaKH` varchar(20) NOT NULL,
  `MaNhanVien` int(11) NOT NULL,
<<<<<<< HEAD
  `MaKho` varchar(20) DEFAULT NULL,
=======
>>>>>>> 3eae421 (update thu kho (xuat))
  `NgayLap` date NOT NULL,
  `NgayQuaHan` date NOT NULL,
  `TongTienHang` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TongChietKhau` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TongTienThue` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TongTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TrangThai` varchar(40) NOT NULL DEFAULT 'Chờ thanh toán'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `donbanhang`
--

INSERT INTO `donbanhang` (`SoDonHang`, `MaKH`, `MaNhanVien`, `MaKho`, `NgayLap`, `NgayQuaHan`, `TongTienHang`, `TongChietKhau`, `TongTienThue`, `TongTien`, `TrangThai`) VALUES
('DH000001', 'KH001', 2, NULL, '2026-10-26', '2026-11-25', 544500.00, 0.00, 43560.00, 588060.00, 'Chờ thanh toán'),
('DH000002', 'KH003', 2, NULL, '2026-10-29', '2026-11-18', 7000000.00, 0.00, 694000.00, 7694000.00, 'Chờ thanh toán'),
('DH000003', 'KH001', 2, NULL, '2026-10-29', '2026-11-28', 5190000.00, 0.00, 519000.00, 5709000.00, 'Chờ thanh toán'),
('DH000004', 'KH001', 2, NULL, '2026-10-29', '2026-11-28', 550000.00, 0.00, 44000.00, 594000.00, 'Chờ thanh toán'),
('DH000005', 'KH001', 2, NULL, '2026-10-29', '2026-11-28', 550000.00, 0.00, 44000.00, 594000.00, 'Chờ thanh toán');
=======
-- Đang đổ dữ liệu cho bảng `donbanhang`
--

INSERT INTO `donbanhang` (`SoDonHang`, `MaKH`, `MaNhanVien`, `NgayLap`, `NgayQuaHan`, `TongTienHang`, `TongChietKhau`, `TongTienThue`, `TongTien`, `TrangThai`) VALUES
('DH000001', 'KH001', 2, '2026-10-26', '2026-11-25', 544500.00, 0.00, 43560.00, 588060.00, 'Chờ thanh toán');
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `donnhaphang`
=======
-- Cấu trúc bảng cho bảng `donnhaphang`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `donnhaphang` (
  `SoDonNhap` varchar(20) NOT NULL,
  `MaNCC` varchar(20) NOT NULL,
  `MaKhoDuKien` varchar(20) NOT NULL,
  `MaChuNPP` int(11) NOT NULL,
  `NgayLap` date NOT NULL,
  `LoaiDon` varchar(10) NOT NULL DEFAULT 'NP',
  `HinhThucThanhToan` varchar(50) NOT NULL,
  `ChietKhauPhanTram` decimal(5,2) NOT NULL DEFAULT 0.00,
  `ThueSuat` decimal(5,2) NOT NULL DEFAULT 0.00,
  `TongTienHang` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TienChietKhau` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TienThue` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TongTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TrangThai` varchar(40) NOT NULL DEFAULT 'Chờ nhận hàng',
  `RequestKey` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `donnhaphang`
=======
-- Đang đổ dữ liệu cho bảng `donnhaphang`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `donnhaphang` (`SoDonNhap`, `MaNCC`, `MaKhoDuKien`, `MaChuNPP`, `NgayLap`, `LoaiDon`, `HinhThucThanhToan`, `ChietKhauPhanTram`, `ThueSuat`, `TongTienHang`, `TienChietKhau`, `TienThue`, `TongTien`, `TrangThai`, `RequestKey`) VALUES
('DN000001', 'NCC01', 'K1', 5, '2026-10-20', 'NP', 'Trả nợ', 5.00, 10.00, 6900000.00, 345000.00, 655500.00, 7210500.00, 'Đã nhận đủ', 'seed-request-0001'),
('DN000002', 'NCC02', 'K2', 5, '2026-10-22', 'IN', 'Trả ngay', 0.00, 10.00, 7000000.00, 0.00, 700000.00, 7700000.00, 'Đã nhận đủ', 'seed-request-0002'),
<<<<<<< HEAD
('DN000003', 'NCC02', 'K2', 5, '2026-10-26', 'ND', 'Ký gửi', 0.00, 10.00, 9600000.00, 0.00, 960000.00, 10560000.00, 'Đã nhận một phần', '97fe1743f61e8ea82884e64b'),
('DN000004', 'NCC03', 'K2', 5, '2026-10-28', 'NP', 'Trả nợ', 5.00, 10.00, 9600000.00, 480000.00, 912000.00, 10032000.00, 'Đã nhận một phần', 'e7afb8d547a10ac0e26eac6a'),
('DN000005', 'NCC03', 'K3', 5, '2026-10-28', 'NP', 'Trả nợ', 0.00, 10.00, 14400000.00, 0.00, 1440000.00, 15840000.00, 'Chờ nhận hàng', '68b9dd5c853420cfc138d1b079af78bf6b06c556668971e1'),
('DN000006', 'NCC03', 'K3', 5, '2026-10-29', 'NP', 'Trả nợ', 5.00, 10.00, 85480000.00, 4274000.00, 8120600.00, 89326600.00, 'Chờ nhận hàng', 'db7dd38a5ea79264cfcfbf8c352819d0f60ee2ff4fc28829'),
('DN000007', 'NCC01', 'K2', 5, '2026-10-29', 'IN', 'Trả ngay', 0.00, 10.00, 131000000.00, 0.00, 13100000.00, 144100000.00, 'Chờ nhận hàng', 'd9b1f17170af225c5687aa782046bd783d9a5af52a6f7916'),
('DN000008', 'NCC03', 'K3', 5, '2026-10-29', 'NP', 'Trả nợ', 0.00, 10.00, 174000000.00, 0.00, 17400000.00, 191400000.00, 'Đã nhận đủ', 'f08cc48192b8c8e22309491ae569eeec7bcb8647e3a0651c');
=======
('DN000003', 'NCC02', 'K2', 5, '2026-10-26', 'ND', 'Ký gửi', 0.00, 10.00, 9600000.00, 0.00, 960000.00, 10560000.00, 'Chờ nhận hàng', '97fe1743f61e8ea82884e64b');
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `hanghoa`
=======
-- Cấu trúc bảng cho bảng `hanghoa`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `hanghoa` (
  `MaHang` varchar(20) NOT NULL,
  `TenHang` varchar(180) NOT NULL,
  `MaDanhMuc` varchar(20) NOT NULL,
  `DonViTinh` varchar(30) NOT NULL DEFAULT 'Cái',
  `DonGiaBan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `GiaNhapMacDinh` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ThueSuat` decimal(5,2) NOT NULL DEFAULT 0.00,
  `TrangThai` enum('Hoạt động','Ngừng hoạt động') NOT NULL DEFAULT 'Hoạt động'
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hanghoa`
=======
) ;

--
-- Đang đổ dữ liệu cho bảng `hanghoa`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `hanghoa` (`MaHang`, `TenHang`, `MaDanhMuc`, `DonViTinh`, `DonGiaBan`, `GiaNhapMacDinh`, `ThueSuat`, `TrangThai`) VALUES
('H1', 'Sữa bột Alpha Gold', 'DM001', 'Thùng', 4500000.00, 4000000.00, 10.00, 'Hoạt động'),
('H2', 'Sữa tươi tiệt trùng', 'DM002', 'Thùng', 300000.00, 250000.00, 8.00, 'Hoạt động'),
('H3', 'Bánh quy bơ', 'DM003', 'Thùng', 550000.00, 480000.00, 8.00, 'Hoạt động'),
('H4', 'Nước tăng lực', 'DM004', 'Thùng', 230000.00, 200000.00, 10.00, 'Hoạt động'),
('H5', 'Ngũ cốc dinh dưỡng', 'DM005', 'Thùng', 1550000.00, 1400000.00, 10.00, 'Hoạt động'),
('H6', 'Trà xanh đóng chai', 'DM004', 'Thùng', 180000.00, 150000.00, 10.00, 'Hoạt động');

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `khachhang`
=======
-- Cấu trúc bảng cho bảng `khachhang`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `khachhang` (
  `MaKH` varchar(20) NOT NULL,
  `TenKH` varchar(150) NOT NULL,
  `DienThoai` varchar(20) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `HanNo` int(11) NOT NULL DEFAULT 30,
  `HanMucNo` decimal(18,2) NOT NULL DEFAULT 0.00,
  `NoTrongHan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `NoQuaHan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TrangThai` enum('Hoạt động','Ngừng hoạt động') NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `khachhang`
--

INSERT INTO `khachhang` (`MaKH`, `TenKH`, `DienThoai`, `DiaChi`, `HanNo`, `HanMucNo`, `NoTrongHan`, `NoQuaHan`, `TrangThai`) VALUES
('KH001', 'Cửa hàng An Phát', '0909000001', 'Quận 1, TP.HCM', 30, 50000000.00, 9485060.00, 0.00, 'Hoạt động'),
('KH002', 'Siêu thị Minh Long', '0909000002', 'Thủ Đức, TP.HCM', 15, 30000000.00, 500000.00, 100000.00, 'Hoạt động'),
('KH003', 'Đại lý Hòa Bình', '0909000003', 'Bình Thạnh, TP.HCM', 20, 40000000.00, 7694000.00, 0.00, 'Hoạt động');
=======
-- Đang đổ dữ liệu cho bảng `khachhang`
--

INSERT INTO `khachhang` (`MaKH`, `TenKH`, `DienThoai`, `DiaChi`, `HanNo`, `HanMucNo`, `NoTrongHan`, `NoQuaHan`, `TrangThai`) VALUES
('KH001', 'Cửa hàng An Phát', '0909000001', 'Quận 1, TP.HCM', 30, 50000000.00, 2588060.00, 0.00, 'Hoạt động'),
('KH002', 'Siêu thị Minh Long', '0909000002', 'Thủ Đức, TP.HCM', 15, 30000000.00, 500000.00, 100000.00, 'Hoạt động'),
('KH003', 'Đại lý Hòa Bình', '0909000003', 'Bình Thạnh, TP.HCM', 20, 40000000.00, 0.00, 0.00, 'Hoạt động');
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `kho`
=======
-- Cấu trúc bảng cho bảng `kho`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `kho` (
  `MaKho` varchar(20) NOT NULL,
  `TenKho` varchar(120) NOT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `TrangThai` enum('Hoạt động','Ngừng hoạt động') NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `kho`
=======
-- Đang đổ dữ liệu cho bảng `kho`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `kho` (`MaKho`, `TenKho`, `DiaChi`, `TrangThai`) VALUES
('K1', 'Kho Tổng', 'TP.HCM', 'Hoạt động'),
('K2', 'Kho HCM', 'Quận 7, TP.HCM', 'Hoạt động'),
('K3', 'Kho Đồng Nai', 'Biên Hòa, Đồng Nai', 'Hoạt động');

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `lohangnhap`
--

CREATE TABLE `lohangnhap` (
  `MaLo` bigint(20) UNSIGNED NOT NULL,
  `MaKho` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `MaPhieuNhap` varchar(20) DEFAULT NULL,
  `NgayNhap` date NOT NULL,
  `SoLuongNhap` decimal(18,2) NOT NULL,
  `SoLuongCon` decimal(18,2) NOT NULL,
  `Nguon` varchar(20) NOT NULL DEFAULT 'RECEIPT'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lohangnhap`
--

INSERT INTO `lohangnhap` (`MaLo`, `MaKho`, `MaHang`, `MaPhieuNhap`, `NgayNhap`, `SoLuongNhap`, `SoLuongCon`, `Nguon`) VALUES
(1, 'K2', 'H3', 'PN-261028-001', '2026-10-28', 8.00, 8.00, 'RECEIPT'),
(2, 'K2', 'H3', 'PN-261028-002', '2026-10-28', 10.00, 10.00, 'RECEIPT'),
(3, 'K2', 'H3', 'PN-261028-003', '2026-10-28', 11.00, 11.00, 'RECEIPT'),
(4, 'K3', 'H3', 'PN-261029-001', '2026-10-29', 50.00, 50.00, 'RECEIPT'),
(5, 'K3', 'H5', 'PN-261029-001', '2026-10-29', 1.00, 1.00, 'RECEIPT'),
(6, 'K3', 'H3', 'PN-261029-002', '2026-10-29', 50.00, 50.00, 'RECEIPT'),
(7, 'K3', 'H5', 'PN-261029-002', '2026-10-29', 89.00, 89.00, 'RECEIPT'),
(8, 'K1', 'H1', NULL, '1900-01-01', 61.00, 61.00, 'OPENING'),
(9, 'K1', 'H2', NULL, '1900-01-01', 110.00, 110.00, 'OPENING'),
(10, 'K1', 'H3', NULL, '1900-01-01', 40.00, 40.00, 'OPENING'),
(11, 'K1', 'H4', NULL, '1900-01-01', 80.00, 80.00, 'OPENING'),
(12, 'K1', 'H5', NULL, '1900-01-01', 25.00, 25.00, 'OPENING'),
(13, 'K1', 'H6', NULL, '1900-01-01', 60.00, 60.00, 'OPENING'),
(14, 'K2', 'H1', NULL, '1900-01-01', 15.00, 15.00, 'OPENING'),
(15, 'K2', 'H2', NULL, '1900-01-01', 50.00, 50.00, 'OPENING'),
(16, 'K2', 'H3', NULL, '1900-01-01', 20.00, 20.00, 'OPENING'),
(17, 'K2', 'H4', NULL, '1900-01-01', 75.00, 75.00, 'OPENING'),
(18, 'K2', 'H5', NULL, '1900-01-01', 10.00, 10.00, 'OPENING'),
(19, 'K2', 'H6', NULL, '1900-01-01', 70.00, 70.00, 'OPENING'),
(20, 'K3', 'H1', NULL, '1900-01-01', 5.00, 5.00, 'OPENING'),
(21, 'K3', 'H2', NULL, '1900-01-01', 30.00, 30.00, 'OPENING'),
(22, 'K3', 'H3', NULL, '1900-01-01', 15.00, 15.00, 'OPENING'),
(23, 'K3', 'H4', NULL, '1900-01-01', 20.00, 20.00, 'OPENING'),
(24, 'K3', 'H5', NULL, '1900-01-01', 8.00, 8.00, 'OPENING'),
(25, 'K3', 'H6', NULL, '1900-01-01', 20.00, 20.00, 'OPENING');

-- --------------------------------------------------------

--
-- Table structure for table `nhacungcap`
=======
-- Cấu trúc bảng cho bảng `nhacungcap`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `nhacungcap` (
  `MaNCC` varchar(20) NOT NULL,
  `TenNCC` varchar(180) NOT NULL,
  `DienThoai` varchar(20) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `TrangThai` enum('Hoạt động','Ngừng hoạt động') NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `nhacungcap`
=======
-- Đang đổ dữ liệu cho bảng `nhacungcap`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `nhacungcap` (`MaNCC`, `TenNCC`, `DienThoai`, `DiaChi`, `TrangThai`) VALUES
('NCC01', 'Công ty TNHH Sữa Việt Nam (Vinamilk)', '02838286688', 'TP.HCM', 'Hoạt động'),
('NCC02', 'Công ty TNHH Nestles Việt Nam', '02839113737', 'Đồng Nai', 'Hoạt động'),
('NCC03', 'Công ty Cổ phần Thực phẩm Quốc tế (Interfood)', '02513836232', 'Đồng Nai', 'Hoạt động');

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `nhomquyen`
=======
-- Cấu trúc bảng cho bảng `nhomquyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `nhomquyen` (
  `MaNhomQuyen` int(11) NOT NULL,
  `MaQuyen` varchar(30) NOT NULL,
  `TenNhomQuyen` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
<<<<<<< HEAD
-- Dumping data for table `nhomquyen`
=======
-- Đang đổ dữ liệu cho bảng `nhomquyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `nhomquyen` (`MaNhomQuyen`, `MaQuyen`, `TenNhomQuyen`) VALUES
(1, 'ADMIN', 'Admin'),
(2, 'NHANVIEN', 'Nhân viên bán hàng'),
(3, 'KETOAN', 'Kế toán'),
(4, 'THUKHO', 'Thủ kho'),
(5, 'CHUNPP', 'Chủ NPP');

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `phieudieuchuyen`
=======
-- Cấu trúc bảng cho bảng `phieudieuchuyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `phieudieuchuyen` (
  `MaPhieuDC` varchar(20) NOT NULL,
  `MaKhoXuat` varchar(20) NOT NULL,
  `MaKhoNhap` varchar(20) NOT NULL,
  `MaThuKho` int(11) NOT NULL,
  `NgayDieuChuyen` date NOT NULL,
  `GhiChu` varchar(500) DEFAULT NULL,
  `TongGiaTri` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TrangThai` varchar(40) NOT NULL DEFAULT 'Đã duyệt'
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieudieuchuyen`
--

INSERT INTO `phieudieuchuyen` (`MaPhieuDC`, `MaKhoXuat`, `MaKhoNhap`, `MaThuKho`, `NgayDieuChuyen`, `GhiChu`, `TongGiaTri`, `TrangThai`) VALUES
('DC000001', 'K3', 'K1', 6, '2026-10-29', 'ddieudwd', 20000000.00, 'Đã duyệt');
=======
) ;
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `phieunhapkho`
=======
-- Cấu trúc bảng cho bảng `phieunhapkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `phieunhapkho` (
  `MaPhieuNhap` varchar(20) NOT NULL,
  `SoDonNhap` varchar(20) NOT NULL,
  `LoaiDon` varchar(10) NOT NULL,
  `NgayLap` date NOT NULL,
  `MaThuKho` int(11) NOT NULL,
  `DiscAmt` decimal(18,2) NOT NULL DEFAULT 0.00,
  `PromAmt` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ComAmt` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TaxAmt` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TotalAmt` decimal(18,2) NOT NULL DEFAULT 0.00,
  `TrangThai` varchar(40) NOT NULL DEFAULT 'Đã duyệt'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

<<<<<<< HEAD
--
-- Dumping data for table `phieunhapkho`
--

INSERT INTO `phieunhapkho` (`MaPhieuNhap`, `SoDonNhap`, `LoaiDon`, `NgayLap`, `MaThuKho`, `DiscAmt`, `PromAmt`, `ComAmt`, `TaxAmt`, `TotalAmt`, `TrangThai`) VALUES
('PN-261028-001', 'DN000003', 'ND', '2026-10-28', 4, 0.00, 0.00, 0.00, 384000.00, 4224000.00, 'Đã duyệt'),
('PN-261028-002', 'DN000003', 'ND', '2026-10-28', 4, 0.00, 0.00, 0.00, 480000.00, 5280000.00, 'Đã duyệt'),
('PN-261028-003', 'DN000004', 'NP', '2026-10-28', 4, 264000.00, 0.00, 0.00, 528000.00, 5544000.00, 'Đã duyệt'),
('PN-261029-001', 'DN000008', 'NP', '2026-10-29', 6, 1270000.00, 0.00, 0.00, 2540000.00, 26670000.00, 'Đã duyệt'),
('PN-261029-002', 'DN000008', 'NP', '2026-10-29', 6, 0.00, 0.00, 0.00, 14860000.00, 163460000.00, 'Đã duyệt');

-- --------------------------------------------------------

--
-- Table structure for table `taikhoan`
=======
-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `taikhoan`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `taikhoan` (
  `MaTaiKhoan` int(11) NOT NULL,
  `TenDangNhap` varchar(60) NOT NULL,
  `MatKhau` varchar(64) NOT NULL,
  `HoTen` varchar(120) NOT NULL,
  `MaNhomQuyen` int(11) NOT NULL,
<<<<<<< HEAD
  `TrangThai` enum('Hoạt động','Khóa') NOT NULL DEFAULT 'Hoạt động',
  `Mota` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `taikhoan`
--

INSERT INTO `taikhoan` (`MaTaiKhoan`, `TenDangNhap`, `MatKhau`, `HoTen`, `MaNhomQuyen`, `TrangThai`, `Mota`) VALUES
(1, 'admin', '827ccb0eea8a706c4c34a16891f84e7b', 'Nguyễn Hữu Tiến', 1, 'Hoạt động', 'quản lí tài khoản hệ thống'),
(2, 'nhanvien_01', '827ccb0eea8a706c4c34a16891f84e7b', 'Như Ý Sales', 2, 'Hoạt động', 'Lập đơn bán hàng dành cho Nhân viên bán hàng'),
(3, 'ketoan_lan', '827ccb0eea8a706c4c34a16891f84e7b', 'Trí Nguyễn ', 3, 'Hoạt động', 'Thêm danh mục dành cho Kế Toán'),
(4, 'thukho_nam', '827ccb0eea8a706c4c34a16891f84e7b', 'Huỳnh Trí Vỹ ', 4, 'Hoạt động', 'Lập phiếu nhập kho,lập phiếu điều chuyển dành cho Thủ KHO'),
(5, 'chunpp_01', '827ccb0eea8a706c4c34a16891f84e7b', 'Nguyễn Thị Hồng Thắm', 5, 'Hoạt động', 'Thêm đơn nhập hàng dành cho CNPP'),
(6, 'datthanh', '827ccb0eea8a706c4c34a16891f84e7b', 'Nguyễn Trung Đạt Thành', 4, 'Hoạt động', 'Lập phiếu nhập kho và Lập phiếu điều chuyển dành cho Thủ Kho');
=======
  `TrangThai` enum('Hoạt động','Khóa') NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `taikhoan`
--

INSERT INTO `taikhoan` (`MaTaiKhoan`, `TenDangNhap`, `MatKhau`, `HoTen`, `MaNhomQuyen`, `TrangThai`) VALUES
(1, 'admin', '827ccb0eea8a706c4c34a16891f84e7b', 'Quản trị hệ thống', 1, 'Hoạt động'),
(2, 'nhanvien_01', '827ccb0eea8a706c4c34a16891f84e7b', 'Nguyễn Minh Sales', 2, 'Hoạt động'),
(3, 'ketoan_lan', '827ccb0eea8a706c4c34a16891f84e7b', 'Nguyễn Thị Lan', 3, 'Hoạt động'),
(4, 'thukho_nam', '827ccb0eea8a706c4c34a16891f84e7b', 'Trần Văn Nam', 4, 'Hoạt động'),
(5, 'chunpp_01', '827ccb0eea8a706c4c34a16891f84e7b', 'Chủ NPP Thành Shop', 5, 'Hoạt động');
>>>>>>> 3eae421 (update thu kho (xuat))

-- --------------------------------------------------------

--
<<<<<<< HEAD
-- Table structure for table `tonkho`
=======
-- Cấu trúc bảng cho bảng `tonkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--

CREATE TABLE `tonkho` (
  `MaKho` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `SoLuongTon` decimal(18,2) NOT NULL DEFAULT 0.00,
  `CapNhatLuc` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
<<<<<<< HEAD
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tonkho`
=======
) ;

--
-- Đang đổ dữ liệu cho bảng `tonkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--

INSERT INTO `tonkho` (`MaKho`, `MaHang`, `SoLuongTon`, `CapNhatLuc`) VALUES
('K1', 'H1', 61.00, '2026-10-26 18:03:30'),
<<<<<<< HEAD
('K1', 'H2', 110.00, '2026-12-04 11:23:18'),
('K1', 'H3', 40.00, '2026-10-26 16:24:31'),
('K1', 'H4', 80.00, '2026-12-04 11:23:18'),
=======
('K1', 'H2', 110.00, '2026-10-26 18:03:30'),
('K1', 'H3', 40.00, '2026-10-26 16:24:31'),
('K1', 'H4', 80.00, '2026-10-26 16:24:31'),
>>>>>>> 3eae421 (update thu kho (xuat))
('K1', 'H5', 25.00, '2026-10-26 16:24:31'),
('K1', 'H6', 60.00, '2026-10-26 16:24:31'),
('K2', 'H1', 15.00, '2026-10-26 16:24:31'),
('K2', 'H2', 50.00, '2026-10-26 16:24:31'),
<<<<<<< HEAD
('K2', 'H3', 49.00, '2026-10-28 20:16:10'),
('K2', 'H4', 75.00, '2026-10-26 19:03:52'),
('K2', 'H5', 10.00, '2026-10-26 16:24:31'),
('K2', 'H6', 70.00, '2026-10-26 19:04:03'),
('K3', 'H1', 5.00, '2026-12-03 23:09:33'),
('K3', 'H2', 30.00, '2026-10-26 16:24:31'),
('K3', 'H3', 115.00, '2026-12-03 23:02:43'),
('K3', 'H4', 20.00, '2026-10-26 16:24:31'),
('K3', 'H5', 98.00, '2026-10-29 08:13:26'),
('K3', 'H6', 20.00, '2026-10-26 16:24:31');

-- --------------------------------------------------------

--
-- Table structure for table `xuatkholo`
--

CREATE TABLE `xuatkholo` (
  `SoDonHang` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `MaLo` bigint(20) UNSIGNED NOT NULL,
  `SoLuong` decimal(18,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `chitietdieuchuyen`
=======
('K2', 'H3', 20.00, '2026-10-26 16:24:31'),
('K2', 'H4', 74.98, '2026-10-26 19:03:52'),
('K2', 'H5', 10.00, '2026-10-26 16:24:31'),
('K2', 'H6', 70.00, '2026-10-26 19:04:03'),
('K3', 'H1', 10.00, '2026-10-26 16:24:31'),
('K3', 'H2', 30.00, '2026-10-26 16:24:31'),
('K3', 'H3', 15.00, '2026-10-26 16:24:31'),
('K3', 'H4', 20.00, '2026-10-26 16:24:31'),
('K3', 'H5', 8.00, '2026-10-26 16:24:31'),
('K3', 'H6', 20.00, '2026-10-26 16:24:31');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `chitietdieuchuyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietdieuchuyen`
  ADD PRIMARY KEY (`MaPhieuDC`,`MaHang`),
  ADD KEY `FK_CTDC_Hang` (`MaHang`);

--
<<<<<<< HEAD
-- Indexes for table `chitietdonban`
=======
-- Chỉ mục cho bảng `chitietdonban`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietdonban`
  ADD PRIMARY KEY (`SoDonHang`,`MaHang`),
  ADD KEY `FK_CTDonBan_Hang` (`MaHang`);

--
<<<<<<< HEAD
-- Indexes for table `chitietdonnhap`
=======
-- Chỉ mục cho bảng `chitietdonnhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietdonnhap`
  ADD PRIMARY KEY (`SoDonNhap`,`MaHang`),
  ADD KEY `FK_CTDonNhap_Hang` (`MaHang`);

--
<<<<<<< HEAD
-- Indexes for table `chitietphieunhap`
=======
-- Chỉ mục cho bảng `chitietphieunhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietphieunhap`
  ADD PRIMARY KEY (`MaPhieuNhap`,`MaHang`),
  ADD KEY `FK_CTPhieuNhap_Hang` (`MaHang`),
  ADD KEY `FK_CTPhieuNhap_Kho` (`MaKho`);

--
<<<<<<< HEAD
-- Indexes for table `danhmuchang`
=======
-- Chỉ mục cho bảng `danhmuchang`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `danhmuchang`
  ADD PRIMARY KEY (`MaDanhMuc`),
  ADD UNIQUE KEY `ChungLoai` (`ChungLoai`);

--
<<<<<<< HEAD
-- Indexes for table `donbanhang`
=======
-- Chỉ mục cho bảng `donbanhang`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `donbanhang`
  ADD PRIMARY KEY (`SoDonHang`),
  ADD KEY `FK_DonBan_KhachHang` (`MaKH`),
<<<<<<< HEAD
  ADD KEY `FK_DonBan_NhanVien` (`MaNhanVien`),
  ADD KEY `IDX_DonBan_MaKho` (`MaKho`);

--
-- Indexes for table `donnhaphang`
=======
  ADD KEY `FK_DonBan_NhanVien` (`MaNhanVien`);

--
-- Chỉ mục cho bảng `donnhaphang`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `donnhaphang`
  ADD PRIMARY KEY (`SoDonNhap`),
  ADD UNIQUE KEY `RequestKey` (`RequestKey`),
  ADD KEY `FK_DonNhap_NCC` (`MaNCC`),
  ADD KEY `FK_DonNhap_Kho` (`MaKhoDuKien`),
  ADD KEY `FK_DonNhap_ChuNPP` (`MaChuNPP`);

--
<<<<<<< HEAD
-- Indexes for table `hanghoa`
=======
-- Chỉ mục cho bảng `hanghoa`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `hanghoa`
  ADD PRIMARY KEY (`MaHang`),
  ADD KEY `FK_HangHoa_DanhMuc` (`MaDanhMuc`);

--
<<<<<<< HEAD
-- Indexes for table `khachhang`
=======
-- Chỉ mục cho bảng `khachhang`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `khachhang`
  ADD PRIMARY KEY (`MaKH`);

--
<<<<<<< HEAD
-- Indexes for table `kho`
=======
-- Chỉ mục cho bảng `kho`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `kho`
  ADD PRIMARY KEY (`MaKho`);

--
<<<<<<< HEAD
-- Indexes for table `lohangnhap`
--
ALTER TABLE `lohangnhap`
  ADD PRIMARY KEY (`MaLo`),
  ADD UNIQUE KEY `UQ_LoHang_Phieu_Kho_Hang` (`MaPhieuNhap`,`MaKho`,`MaHang`),
  ADD KEY `IDX_LoHang_FIFO` (`MaKho`,`MaHang`,`SoLuongCon`,`NgayNhap`,`MaLo`),
  ADD KEY `FK_LoHang_Hang` (`MaHang`);

--
-- Indexes for table `nhacungcap`
=======
-- Chỉ mục cho bảng `nhacungcap`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `nhacungcap`
  ADD PRIMARY KEY (`MaNCC`);

--
<<<<<<< HEAD
-- Indexes for table `nhomquyen`
=======
-- Chỉ mục cho bảng `nhomquyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `nhomquyen`
  ADD PRIMARY KEY (`MaNhomQuyen`),
  ADD UNIQUE KEY `MaQuyen` (`MaQuyen`),
  ADD UNIQUE KEY `TenNhomQuyen` (`TenNhomQuyen`);

--
<<<<<<< HEAD
-- Indexes for table `phieudieuchuyen`
=======
-- Chỉ mục cho bảng `phieudieuchuyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `phieudieuchuyen`
  ADD PRIMARY KEY (`MaPhieuDC`),
  ADD KEY `FK_DC_KhoXuat` (`MaKhoXuat`),
  ADD KEY `FK_DC_KhoNhap` (`MaKhoNhap`),
  ADD KEY `FK_DC_ThuKho` (`MaThuKho`);

--
<<<<<<< HEAD
-- Indexes for table `phieunhapkho`
=======
-- Chỉ mục cho bảng `phieunhapkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `phieunhapkho`
  ADD PRIMARY KEY (`MaPhieuNhap`),
  ADD KEY `FK_PhieuNhap_DonNhap` (`SoDonNhap`),
  ADD KEY `FK_PhieuNhap_ThuKho` (`MaThuKho`);

--
<<<<<<< HEAD
-- Indexes for table `taikhoan`
=======
-- Chỉ mục cho bảng `taikhoan`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`MaTaiKhoan`),
  ADD UNIQUE KEY `TenDangNhap` (`TenDangNhap`),
  ADD KEY `FK_TaiKhoan_NhomQuyen` (`MaNhomQuyen`);

--
<<<<<<< HEAD
-- Indexes for table `tonkho`
=======
-- Chỉ mục cho bảng `tonkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `tonkho`
  ADD PRIMARY KEY (`MaKho`,`MaHang`),
  ADD KEY `FK_TonKho_HangHoa` (`MaHang`);

--
<<<<<<< HEAD
-- Indexes for table `xuatkholo`
--
ALTER TABLE `xuatkholo`
  ADD PRIMARY KEY (`SoDonHang`,`MaHang`,`MaLo`),
  ADD KEY `IDX_XuatKhoLo_MaLo` (`MaLo`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `lohangnhap`
--
ALTER TABLE `lohangnhap`
  MODIFY `MaLo` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `nhomquyen`
=======
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `nhomquyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `nhomquyen`
  MODIFY `MaNhomQuyen` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
<<<<<<< HEAD
-- AUTO_INCREMENT for table `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `MaTaiKhoan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chitietdieuchuyen`
=======
-- AUTO_INCREMENT cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `MaTaiKhoan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `chitietdieuchuyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietdieuchuyen`
  ADD CONSTRAINT `FK_CTDC_Hang` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`),
  ADD CONSTRAINT `FK_CTDC_Phieu` FOREIGN KEY (`MaPhieuDC`) REFERENCES `phieudieuchuyen` (`MaPhieuDC`) ON DELETE CASCADE;

--
<<<<<<< HEAD
-- Constraints for table `chitietdonban`
=======
-- Các ràng buộc cho bảng `chitietdonban`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietdonban`
  ADD CONSTRAINT `FK_CTDonBan_Don` FOREIGN KEY (`SoDonHang`) REFERENCES `donbanhang` (`SoDonHang`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_CTDonBan_Hang` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`);

--
<<<<<<< HEAD
-- Constraints for table `chitietdonnhap`
=======
-- Các ràng buộc cho bảng `chitietdonnhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietdonnhap`
  ADD CONSTRAINT `FK_CTDonNhap_Don` FOREIGN KEY (`SoDonNhap`) REFERENCES `donnhaphang` (`SoDonNhap`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_CTDonNhap_Hang` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`);

--
<<<<<<< HEAD
-- Constraints for table `chitietphieunhap`
=======
-- Các ràng buộc cho bảng `chitietphieunhap`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `chitietphieunhap`
  ADD CONSTRAINT `FK_CTPhieuNhap_Hang` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`),
  ADD CONSTRAINT `FK_CTPhieuNhap_Kho` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`MaKho`),
  ADD CONSTRAINT `FK_CTPhieuNhap_Phieu` FOREIGN KEY (`MaPhieuNhap`) REFERENCES `phieunhapkho` (`MaPhieuNhap`) ON DELETE CASCADE;

--
<<<<<<< HEAD
-- Constraints for table `donbanhang`
--
ALTER TABLE `donbanhang`
  ADD CONSTRAINT `FK_DonBan_KhachHang` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  ADD CONSTRAINT `FK_DonBan_Kho` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`MaKho`),
  ADD CONSTRAINT `FK_DonBan_NhanVien` FOREIGN KEY (`MaNhanVien`) REFERENCES `taikhoan` (`MaTaiKhoan`);

--
-- Constraints for table `donnhaphang`
=======
-- Các ràng buộc cho bảng `donbanhang`
--
ALTER TABLE `donbanhang`
  ADD CONSTRAINT `FK_DonBan_KhachHang` FOREIGN KEY (`MaKH`) REFERENCES `khachhang` (`MaKH`),
  ADD CONSTRAINT `FK_DonBan_NhanVien` FOREIGN KEY (`MaNhanVien`) REFERENCES `taikhoan` (`MaTaiKhoan`);

--
-- Các ràng buộc cho bảng `donnhaphang`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `donnhaphang`
  ADD CONSTRAINT `FK_DonNhap_ChuNPP` FOREIGN KEY (`MaChuNPP`) REFERENCES `taikhoan` (`MaTaiKhoan`),
  ADD CONSTRAINT `FK_DonNhap_Kho` FOREIGN KEY (`MaKhoDuKien`) REFERENCES `kho` (`MaKho`),
  ADD CONSTRAINT `FK_DonNhap_NCC` FOREIGN KEY (`MaNCC`) REFERENCES `nhacungcap` (`MaNCC`);

--
<<<<<<< HEAD
-- Constraints for table `hanghoa`
=======
-- Các ràng buộc cho bảng `hanghoa`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `hanghoa`
  ADD CONSTRAINT `FK_HangHoa_DanhMuc` FOREIGN KEY (`MaDanhMuc`) REFERENCES `danhmuchang` (`MaDanhMuc`);

--
<<<<<<< HEAD
-- Constraints for table `lohangnhap`
--
ALTER TABLE `lohangnhap`
  ADD CONSTRAINT `FK_LoHang_Hang` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`),
  ADD CONSTRAINT `FK_LoHang_Kho` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`MaKho`),
  ADD CONSTRAINT `FK_LoHang_Phieu` FOREIGN KEY (`MaPhieuNhap`) REFERENCES `phieunhapkho` (`MaPhieuNhap`);

--
-- Constraints for table `phieudieuchuyen`
=======
-- Các ràng buộc cho bảng `phieudieuchuyen`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `phieudieuchuyen`
  ADD CONSTRAINT `FK_DC_KhoNhap` FOREIGN KEY (`MaKhoNhap`) REFERENCES `kho` (`MaKho`),
  ADD CONSTRAINT `FK_DC_KhoXuat` FOREIGN KEY (`MaKhoXuat`) REFERENCES `kho` (`MaKho`),
  ADD CONSTRAINT `FK_DC_ThuKho` FOREIGN KEY (`MaThuKho`) REFERENCES `taikhoan` (`MaTaiKhoan`);

--
<<<<<<< HEAD
-- Constraints for table `phieunhapkho`
=======
-- Các ràng buộc cho bảng `phieunhapkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `phieunhapkho`
  ADD CONSTRAINT `FK_PhieuNhap_DonNhap` FOREIGN KEY (`SoDonNhap`) REFERENCES `donnhaphang` (`SoDonNhap`),
  ADD CONSTRAINT `FK_PhieuNhap_ThuKho` FOREIGN KEY (`MaThuKho`) REFERENCES `taikhoan` (`MaTaiKhoan`);

--
<<<<<<< HEAD
-- Constraints for table `taikhoan`
=======
-- Các ràng buộc cho bảng `taikhoan`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `taikhoan`
  ADD CONSTRAINT `FK_TaiKhoan_NhomQuyen` FOREIGN KEY (`MaNhomQuyen`) REFERENCES `nhomquyen` (`MaNhomQuyen`);

--
<<<<<<< HEAD
-- Constraints for table `tonkho`
=======
-- Các ràng buộc cho bảng `tonkho`
>>>>>>> 3eae421 (update thu kho (xuat))
--
ALTER TABLE `tonkho`
  ADD CONSTRAINT `FK_TonKho_HangHoa` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`),
  ADD CONSTRAINT `FK_TonKho_Kho` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`MaKho`);
<<<<<<< HEAD

--
-- Constraints for table `xuatkholo`
--
ALTER TABLE `xuatkholo`
  ADD CONSTRAINT `FK_XuatKhoLo_Don` FOREIGN KEY (`SoDonHang`) REFERENCES `donbanhang` (`SoDonHang`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_XuatKhoLo_Lo` FOREIGN KEY (`MaLo`) REFERENCES `lohangnhap` (`MaLo`);
=======
>>>>>>> 3eae421 (update thu kho (xuat))
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
<<<<<<< HEAD
=======


-- FIFO inventory lots and sales allocation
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

>>>>>>> 3eae421 (update thu kho (xuat))
