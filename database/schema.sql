-- ============================================================
--  TECH PHONE - Schema CSDL
--  Yêu cầu: MySQL 5.7+/8.x hoặc MariaDB 10.4+ (XAMPP đều chạy được)
--  Quy ước: tên bảng/cột viết thường, snake_case, khoá chính ma_*
-- ============================================================

CREATE DATABASE IF NOT EXISTS `techphone`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `techphone`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `phan_hoi_danh_gia`, `danh_gia`, `chi_tiet_don_hang`, `don_hang`,
                     `dia_chi`, `tin_nhan_lien_he`, `san_pham`, `danh_muc`, `nguoi_dung`;

-- ------------------------------------------------------------
-- Người dùng
-- ------------------------------------------------------------
CREATE TABLE `nguoi_dung` (
  `ma_nd`           INT NOT NULL AUTO_INCREMENT,
  `ten`             VARCHAR(100) NOT NULL,
  `email`           VARCHAR(150) NOT NULL,
  `mat_khau`        VARCHAR(255) NOT NULL COMMENT 'bcrypt (password_hash)',
  `so_dien_thoai`   VARCHAR(20)  DEFAULT NULL,
  `vai_tro`         ENUM('user','admin') NOT NULL DEFAULT 'user',
  `hang_thanh_vien` ENUM('bronze','silver','gold','diamond') DEFAULT NULL,
  `token_khoi_phuc` CHAR(64)     DEFAULT NULL COMMENT 'SHA-256 của token đặt lại mật khẩu',
  `token_het_han`   DATETIME     DEFAULT NULL,
  `ngay_tao`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_nd`),
  UNIQUE KEY `uq_nguoi_dung_email` (`email`),
  KEY `idx_nguoi_dung_token` (`token_khoi_phuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sổ địa chỉ giao hàng
CREATE TABLE `dia_chi` (
  `ma_dc`          INT NOT NULL AUTO_INCREMENT,
  `ma_nd`          INT NOT NULL,
  `ten_nguoi_nhan` VARCHAR(100) NOT NULL,
  `so_dien_thoai`  VARCHAR(20)  NOT NULL,
  `dia_chi`        VARCHAR(255) NOT NULL,
  `mac_dinh`       TINYINT(1)   NOT NULL DEFAULT 0,
  `ngay_tao`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_dc`),
  KEY `idx_dia_chi_nd` (`ma_nd`),
  CONSTRAINT `fk_dia_chi_nd` FOREIGN KEY (`ma_nd`) REFERENCES `nguoi_dung` (`ma_nd`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Danh mục (hãng điện thoại + nhóm phụ kiện)
-- loai: phân biệt điện thoại / phụ kiện (thay cho danh sách ID cứng [5,6,7,8] trong code cũ)
-- ------------------------------------------------------------
CREATE TABLE `danh_muc` (
  `ma_dm`    INT NOT NULL AUTO_INCREMENT,
  `ten`      VARCHAR(100) NOT NULL,
  `loai`     ENUM('dien_thoai','phu_kien') NOT NULL DEFAULT 'dien_thoai',
  `mo_ta`    TEXT DEFAULT NULL,
  `ngay_tao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_dm`),
  UNIQUE KEY `uq_danh_muc_ten` (`ten`),
  KEY `idx_danh_muc_loai` (`loai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Sản phẩm
-- bien_the:            [{"color":"Đen","storage":"256GB","price":25990000}, ...]
-- chi_tiet_ky_thuat:   {"Màn hình":{"Kích thước":"6.1 inch"}, ...}
-- danh_sach_anh:       ["uploads/products/a.jpg", ...]
-- ------------------------------------------------------------
CREATE TABLE `san_pham` (
  `ma_sp`               INT NOT NULL AUTO_INCREMENT,
  `ten`                 VARCHAR(255) NOT NULL,
  `ma_dm`               INT DEFAULT NULL,
  `mo_ta`               TEXT NOT NULL,
  `gia_ban`             DECIMAL(15,0) NOT NULL,
  `gia_goc`             DECIMAL(15,0) DEFAULT NULL,
  `ton_kho`             INT NOT NULL DEFAULT 0,
  `xep_hang`            DECIMAL(2,1) NOT NULL DEFAULT 0.0,
  `so_danh_gia`         INT NOT NULL DEFAULT 0,
  `anh_dai_dien`        VARCHAR(255) NOT NULL,
  `la_hang_moi`         TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: mới, 0: cũ',
  `danh_sach_anh`       LONGTEXT DEFAULT NULL CHECK (`danh_sach_anh` IS NULL OR JSON_VALID(`danh_sach_anh`)),
  `chi_tiet_ky_thuat`   LONGTEXT DEFAULT NULL CHECK (`chi_tiet_ky_thuat` IS NULL OR JSON_VALID(`chi_tiet_ky_thuat`)),
  `bien_the`            LONGTEXT DEFAULT NULL CHECK (`bien_the` IS NULL OR JSON_VALID(`bien_the`)),
  `noi_dung_bai_viet`   MEDIUMTEXT DEFAULT NULL,
  `la_flash_sale`       TINYINT(1) NOT NULL DEFAULT 0,
  `giam_gia_flash_sale` DECIMAL(5,2) DEFAULT NULL COMMENT 'Phần trăm giảm trên gia_goc',
  `ngay_tao`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_sp`),
  KEY `idx_san_pham_dm` (`ma_dm`),
  KEY `idx_san_pham_gia` (`gia_ban`),
  KEY `idx_san_pham_ngay_tao` (`ngay_tao`),
  KEY `idx_san_pham_flash` (`la_flash_sale`),
  CONSTRAINT `fk_san_pham_dm` FOREIGN KEY (`ma_dm`) REFERENCES `danh_muc` (`ma_dm`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_san_pham_ton_kho` CHECK (`ton_kho` >= 0),
  CONSTRAINT `chk_san_pham_gia` CHECK (`gia_ban` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Đánh giá & phản hồi
-- ------------------------------------------------------------
CREATE TABLE `danh_gia` (
  `ma_dg`          INT NOT NULL AUTO_INCREMENT,
  `ma_sp`          INT NOT NULL,
  `ma_nd`          INT NOT NULL,
  `diem_xep_hang`  TINYINT NOT NULL,
  `binh_luan`      TEXT DEFAULT NULL,
  `ngay_tao`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_dg`),
  KEY `idx_danh_gia_sp` (`ma_sp`),
  KEY `idx_danh_gia_nd` (`ma_nd`),
  CONSTRAINT `fk_danh_gia_sp` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON DELETE CASCADE,
  CONSTRAINT `fk_danh_gia_nd` FOREIGN KEY (`ma_nd`) REFERENCES `nguoi_dung` (`ma_nd`) ON DELETE CASCADE,
  CONSTRAINT `chk_danh_gia_diem` CHECK (`diem_xep_hang` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `phan_hoi_danh_gia` (
  `ma_phdg`           INT NOT NULL AUTO_INCREMENT,
  `ma_dg`             INT NOT NULL,
  `ma_nd`             INT NOT NULL,
  `noi_dung_phan_hoi` TEXT NOT NULL,
  `ngay_tao`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_phdg`),
  KEY `idx_phdg_dg` (`ma_dg`),
  CONSTRAINT `fk_phdg_dg` FOREIGN KEY (`ma_dg`) REFERENCES `danh_gia` (`ma_dg`) ON DELETE CASCADE,
  CONSTRAINT `fk_phdg_nd` FOREIGN KEY (`ma_nd`) REFERENCES `nguoi_dung` (`ma_nd`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Đơn hàng
-- trang_thai:        vòng đời đơn hàng
-- trang_thai_yeu_cau: yêu cầu huỷ / trả hàng của khách đang chờ admin xử lý
-- ------------------------------------------------------------
CREATE TABLE `don_hang` (
  `ma_dh`                  INT NOT NULL AUTO_INCREMENT,
  `ma_nd`                  INT DEFAULT NULL,
  `ten_khach_hang`         VARCHAR(255) NOT NULL,
  `email_khach_hang`       VARCHAR(255) NOT NULL,
  `sdt_khach_hang`         VARCHAR(20)  NOT NULL,
  `dia_chi_giao_hang`      TEXT NOT NULL,
  `ghi_chu`                TEXT DEFAULT NULL,
  `tam_tinh`               DECIMAL(15,0) NOT NULL DEFAULT 0,
  `giam_gia`               DECIMAL(15,0) NOT NULL DEFAULT 0 COMMENT 'Ưu đãi theo hạng thành viên',
  `tong_tien`              DECIMAL(15,0) NOT NULL,
  `phuong_thuc_thanh_toan` ENUM('cod','bank_transfer') NOT NULL DEFAULT 'cod',
  `da_thanh_toan`          TINYINT(1) NOT NULL DEFAULT 0,
  `trang_thai`             ENUM('dang_cho','dang_xac_nhan','dang_giao','da_giao','da_huy','da_tra_hang') NOT NULL DEFAULT 'dang_cho',
  `trang_thai_yeu_cau`     ENUM('khong_co','cho_huy','cho_tra_hang','da_huy','da_tra_hang','tu_choi_huy','tu_choi_tra_hang') NOT NULL DEFAULT 'khong_co',
  `ly_do_huy_tra`          TEXT DEFAULT NULL,
  `ngay_dat_hang`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_dh`),
  KEY `idx_don_hang_nd` (`ma_nd`),
  KEY `idx_don_hang_trang_thai` (`trang_thai`),
  KEY `idx_don_hang_yeu_cau` (`trang_thai_yeu_cau`),
  KEY `idx_don_hang_ngay` (`ngay_dat_hang`),
  CONSTRAINT `fk_don_hang_nd` FOREIGN KEY (`ma_nd`) REFERENCES `nguoi_dung` (`ma_nd`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chi tiết đơn: lưu "ảnh chụp" tên/ảnh/biến thể tại thời điểm mua
-- => xoá sản phẩm khỏi cửa hàng không làm mất lịch sử đơn hàng.
CREATE TABLE `chi_tiet_don_hang` (
  `ma_ctdh`  INT NOT NULL AUTO_INCREMENT,
  `ma_dh`    INT NOT NULL,
  `ma_sp`    INT DEFAULT NULL,
  `ten_sp`   VARCHAR(255) NOT NULL,
  `bien_the` VARCHAR(150) DEFAULT NULL,
  `anh_sp`   VARCHAR(255) DEFAULT NULL,
  `so_luong` INT NOT NULL,
  `don_gia`  DECIMAL(15,0) NOT NULL,
  PRIMARY KEY (`ma_ctdh`),
  KEY `idx_ctdh_dh` (`ma_dh`),
  KEY `idx_ctdh_sp` (`ma_sp`),
  CONSTRAINT `fk_ctdh_dh` FOREIGN KEY (`ma_dh`) REFERENCES `don_hang` (`ma_dh`) ON DELETE CASCADE,
  CONSTRAINT `fk_ctdh_sp` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON DELETE SET NULL,
  CONSTRAINT `chk_ctdh_so_luong` CHECK (`so_luong` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tin nhắn liên hệ
-- ------------------------------------------------------------
CREATE TABLE `tin_nhan_lien_he` (
  `ma_tlh`            INT NOT NULL AUTO_INCREMENT,
  `ma_nd`             INT DEFAULT NULL,
  `ten_nguoi_gui`     VARCHAR(255) NOT NULL,
  `email_nguoi_gui`   VARCHAR(255) NOT NULL,
  `noi_dung_tin_nhan` TEXT NOT NULL,
  `trang_thai`        ENUM('moi','da_doc','da_tra_loi') NOT NULL DEFAULT 'moi',
  `ngay_gui`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_tlh`),
  KEY `idx_tnlh_trang_thai` (`trang_thai`),
  CONSTRAINT `fk_tnlh_nd` FOREIGN KEY (`ma_nd`) REFERENCES `nguoi_dung` (`ma_nd`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
