-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 21/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Bỏ chức năng "Khởi Tạo Dữ Liệu" - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_21_100000_drop_initial_data_permission
--
--   - Xoá quyền materData_initialData_upload cùng mọi gán quyền của vai trò / người dùng.
--   - Bảng initial_data_files / initial_data_task_skips / initial_data_deadlines và file đã nộp
--     ở storage GIỮ NGUYÊN (dữ liệu cũ), không còn màn hình nào dùng.
--
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB → tab SQL →
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn.
-- Chạy được trước hoặc sau khi upload code mới.
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;

DELETE rp FROM `role_permission` rp
    JOIN `permissions` p ON p.`id` = rp.`permission_id`
    WHERE p.`name` = 'materData_initialData_upload';

DELETE up FROM `user_permission` up
    JOIN `permissions` p ON p.`id` = up.`permission_id`
    WHERE p.`name` = 'materData_initialData_upload';

DELETE FROM `permissions` WHERE `name` = 'materData_initialData_upload';

INSERT INTO `migrations` (`migration`, `batch`)
SELECT t.`migration`, t.`batch` FROM (
    SELECT '2026_12_21_100000_drop_initial_data_permission' AS `migration`, COALESCE(MAX(`batch`), 0) + 1 AS `batch` FROM `migrations`
) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_21_100000_drop_initial_data_permission');
