-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 17/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Định khu thêm chiều CAO (z) = lớp chồng trong một ô - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_17_100000_add_layer_to_locations_table
--
--   - Cột mới locations.layer (lớp chồng trong ô, 1 = sát mặt tầng). Vị trí đang có = lớp 1,
--     mã vị trí đang có KHÔNG đổi.
--   - Tầng khai từ 2 lớp trở lên (Dữ Liệu Gốc → Định Khu → Cấu trúc kho → thẻ "Vị trí cao")
--     thì mã ô có thêm đoạn lớp: 05.2 → 05.2.1, 05.2.2...
--
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB → tab SQL →
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn (cột đã có thì bỏ qua).
-- Upload code mới CÙNG LÚC với chạy script này (code mới đọc cột layer, thiếu cột sẽ lỗi màn Định Khu / Tồn Kho).
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;


-- -----------------------------------------------------------------------------
-- BƯỚC 1: Cột locations.layer (thêm sau cột depth nếu chưa có)
-- -----------------------------------------------------------------------------
SET @wms_has_layer := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'locations' AND COLUMN_NAME = 'layer'
);
SET @wms_sql := IF(@wms_has_layer = 0,
    'ALTER TABLE `locations` ADD COLUMN `layer` smallint(5) unsigned NOT NULL DEFAULT 1 AFTER `depth`',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql;
EXECUTE wms_stmt;
DEALLOCATE PREPARE wms_stmt;


-- -----------------------------------------------------------------------------
-- BƯỚC 2: Ghi nhận migration vào bảng migrations (để php artisan migrate không chạy lại)
-- -----------------------------------------------------------------------------
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch
FROM (
    SELECT '2026_12_17_100000_add_layer_to_locations_table' AS migration
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);


-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY
-- (không SELECT thẳng từ information_schema: phpMyAdmin sẽ chuyển sang CSDL information_schema
--  cho các câu sau và báo "Unknown table 'LOCATIONS' in information_schema")
-- -----------------------------------------------------------------------------
-- Mong đợi: tong_vi_tri = so_vi_tri_lop_1 ngay sau khi chạy, da_ghi_migration = 1
SELECT
    (SELECT COUNT(*) FROM `locations`) AS tong_vi_tri,
    (SELECT COUNT(*) FROM `locations` WHERE `layer` = 1) AS so_vi_tri_lop_1,
    (SELECT COUNT(*) FROM `migrations` WHERE `migration` = '2026_12_17_100000_add_layer_to_locations_table') AS da_ghi_migration;
