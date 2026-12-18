-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 18/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Cờ "In nhãn" của phòng ban - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_18_090000_add_is_label_print_to_deparments
--
--   - Cột mới deparments.is_label_print (Dữ Liệu Gốc → Phòng Ban → ô "In nhãn").
--   - Phòng CÓ cờ: in nhãn ở mọi module (nhập, cấp phát, cách ly - loại bỏ) và cấp phát vật tư
--     phải quét mã xác nhận. Phòng KHÔNG có cờ: không in nhãn, cấp phát không cần quét mã.
--   - Gán sẵn cho phòng có tên viết tắt KTBT, PTPT, KTCL, QC, QC-... (kho lớn có máy in).
--     Phòng khác cần in nhãn thì tick ô "In nhãn" ở màn Phòng Ban.
--
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB → tab SQL →
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn (cột đã có thì bỏ qua, không gán lại cờ).
-- Upload code mới CÙNG LÚC với chạy script này (code mới đọc cột is_label_print, thiếu cột sẽ lỗi).
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;


-- -----------------------------------------------------------------------------
-- BƯỚC 1: Cột deparments.is_label_print + gán sẵn cho kho lớn (chỉ khi cột chưa có)
-- -----------------------------------------------------------------------------
SET @wms_has_col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deparments' AND COLUMN_NAME = 'is_label_print'
);

SET @wms_sql := IF(@wms_has_col = 0,
    'ALTER TABLE `deparments` ADD COLUMN `is_label_print` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_vpp_store`',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql;
EXECUTE wms_stmt;
DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF(@wms_has_col = 0,
    'UPDATE `deparments` SET `is_label_print` = 1 WHERE `shortName` IN (''KTBT'', ''PTPT'', ''KTCL'', ''QC'') OR `shortName` LIKE ''QC-%''',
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
    SELECT '2026_12_18_090000_add_is_label_print_to_deparments' AS migration
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);


-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY: danh sách phòng đang bật "In nhãn", da_ghi_migration = 1
-- -----------------------------------------------------------------------------
SELECT id, shortName, name, is_label_print FROM `deparments` WHERE `is_label_print` = 1 ORDER BY id;
SELECT COUNT(*) AS da_ghi_migration FROM `migrations` WHERE `migration` = '2026_12_18_090000_add_is_label_print_to_deparments';
