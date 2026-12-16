-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 16/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Mua hàng VPP theo luồng thực tế - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_15_090000_vpp_purchase_by_hc_with_store_check
--
--   HC lập phiếu mua hàng VPP (từ Tổng hợp đề nghị cấp phát VPP theo tháng)
--   -> Gửi HC-Kho VPP kiểm tra: kho sửa số lượng theo tồn kho, bấm "Đã kiểm tra"
--   -> HC trình ký: Quản Lý Bộ Phận HC -> Ban Giám Đốc có phạm vi
--   -> HC tiếp nhận, xử lý mua hàng
--   -> HC-Kho VPP nhận hàng, nhập kho VPP, bấm Hoàn thành từng VPP.
--
-- PHẢI CHẠY database/update_20261215.sql TRƯỚC (tách phòng HC khỏi kho VPP). Chưa chạy thì
-- bước 0 báo lỗi và dừng, không đổi gì.
--
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB → tab SQL →
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn (có kiểm tra tồn tại / dữ liệu đã có thì bỏ qua).
-- Upload code mới CÙNG LÚC với chạy script này.
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;

-- Giờ hệ thống theo Asia/Ho_Chi_Minh (giống now() của Laravel), không phụ thuộc múi giờ MySQL server
SET @wms_now := CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00');

DELIMITER $$

-- -----------------------------------------------------------------------------
-- BƯỚC 0: Kiểm tra đã chạy update_20261215.sql (cột Giữ kho VPP + phòng "HC-Kho VPP" đã tách)
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS wms_20261216_check_prerequisite $$
CREATE PROCEDURE wms_20261216_check_prerequisite()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deparments' AND COLUMN_NAME = 'is_vpp_store'
    ) OR NOT EXISTS (
        SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_12_090000_split_hc_department_from_vpp_store'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Chua chay database/update_20261215.sql - hay chay file do truoc roi chay lai file nay.';
    END IF;
END $$

-- Thủ tục phụ: thêm cột nếu chưa có
DROP PROCEDURE IF EXISTS wms_20261216_add_column $$
CREATE PROCEDURE wms_20261216_add_column(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_definition TEXT)
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
    ) THEN
        SET @wms_sql := CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE wms_stmt FROM @wms_sql;
        EXECUTE wms_stmt;
        DEALLOCATE PREPARE wms_stmt;
    END IF;
END $$

-- Lịch sử thay đổi DL gốc Phòng Ban (cùng ảnh chụp như DepartmentController / DataMasterHistory)
DROP PROCEDURE IF EXISTS wms_20261216_department_history $$
CREATE PROCEDURE wms_20261216_department_history(IN p_id BIGINT UNSIGNED, IN p_note TEXT, IN p_now DATETIME)
BEGIN
    INSERT INTO `datamaster_histories`
        (`table_name`, `record_id`, `action`, `snapshot`, `change_note`, `change_reason`, `created_by`, `created_at`)
    SELECT
        'deparments',
        d.`id`,
        'Cập nhật',
        CONCAT(
            '{',
            JSON_QUOTE('Người tạo'), ':', JSON_QUOTE('—'), ',',
            JSON_QUOTE('Ngày tạo'), ':', JSON_QUOTE(IFNULL(DATE_FORMAT(d.`created_at`, '%d/%m/%Y %H:%i'), '—')), ',',
            JSON_QUOTE('Công ty'), ':', JSON_QUOTE(IF(TRIM(IFNULL(c.`name`, '')) = '', '—', c.`name`)), ',',
            JSON_QUOTE('Tên viết tắt'), ':', JSON_QUOTE(IF(TRIM(IFNULL(d.`shortName`, '')) = '', '—', d.`shortName`)), ',',
            JSON_QUOTE('Tên phòng ban'), ':', JSON_QUOTE(IF(TRIM(IFNULL(d.`name`, '')) = '', '—', d.`name`)), ',',
            JSON_QUOTE('Phòng ban chung'), ':', JSON_QUOTE(CASE d.`is_general` WHEN 1 THEN 'Không' WHEN 0 THEN 'Có' ELSE '—' END), ',',
            JSON_QUOTE('Bộ phận mua hàng'), ':', JSON_QUOTE(CASE d.`purchasing_key` WHEN 'supply' THEN 'Cung Ứng' WHEN 'admin' THEN 'Hành Chánh' ELSE '—' END), ',',
            JSON_QUOTE('Giữ kho VPP'), ':', JSON_QUOTE(CASE d.`is_vpp_store` WHEN 0 THEN 'Không' WHEN 1 THEN 'Có' ELSE '—' END), ',',
            JSON_QUOTE('Trạng thái sử dụng'), ':', JSON_QUOTE(IF(d.`isActive`, 'Hoạt động', 'Đã khoá')),
            '}'
        ),
        p_note,
        'Mua hàng VPP chuyển về phòng Hành Chính',
        'Hệ thống',
        p_now
    FROM `deparments` d
    LEFT JOIN `companies` c ON c.`id` = d.`company_id`
    WHERE d.`id` = p_id;
END $$

-- -----------------------------------------------------------------------------
-- BƯỚC 2: Bộ phận mua hàng VPP (purchasing_key = admin) chuyển từ phòng kho "HC-Kho VPP" sang phòng
--   Hành Chính cùng công ty (phòng tách ra 12/12, mã HC). Cờ Giữ kho VPP không đổi.
--   Phiếu mua hàng VPP đã lập ở phòng kho chuyển sang phòng Hành Chính, ghi phòng kho kiểm tra.
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS wms_20261216_move_purchaser $$
CREATE PROCEDURE wms_20261216_move_purchaser(IN p_now DATETIME)
BEGIN
    DECLARE v_last BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_store BIGINT UNSIGNED;
    DECLARE v_store_key VARCHAR(50);
    DECLARE v_company BIGINT UNSIGNED;
    DECLARE v_hc BIGINT UNSIGNED;
    DECLARE v_hc_key VARCHAR(50);
    DECLARE v_hc_name VARCHAR(255);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    store_loop: LOOP
        SET v_store = NULL;
        SELECT MIN(`id`) INTO v_store FROM `deparments` WHERE `is_vpp_store` = 1 AND `id` > v_last;

        IF v_store IS NULL THEN
            LEAVE store_loop;
        END IF;
        SET v_last = v_store;

        SELECT `company_id`, `purchasing_key` INTO v_company, v_store_key FROM `deparments` WHERE `id` = v_store;

        SET v_hc = NULL;
        SELECT MIN(`id`) INTO v_hc FROM `deparments`
        WHERE `company_id` <=> v_company
          AND `id` <> v_store
          AND `is_vpp_store` = 0
          AND `isActive` = 1
          AND `shortName` = 'HC';

        IF v_hc IS NOT NULL THEN
            SELECT `purchasing_key`, `name` INTO v_hc_key, v_hc_name FROM `deparments` WHERE `id` = v_hc;

            IF v_store_key = 'admin' THEN
                UPDATE `deparments` SET `purchasing_key` = NULL, `updated_at` = p_now WHERE `id` = v_store;
                CALL wms_20261216_department_history(v_store,
                    CONCAT('Bộ phận mua hàng: Hành Chánh → (trống). Mua hàng VPP chuyển sang phòng ', v_hc_name,
                        '; kho chỉ kiểm tra tồn, nhập kho và xác nhận hoàn thành.'),
                    p_now);
            END IF;

            IF NOT (v_hc_key <=> 'admin') THEN
                UPDATE `deparments` SET `purchasing_key` = 'admin', `updated_at` = p_now WHERE `id` = v_hc;
                CALL wms_20261216_department_history(v_hc,
                    CONCAT('Bộ phận mua hàng: ', IF(IFNULL(v_hc_key, '') = '', '(trống)', v_hc_key),
                        ' → Hành Chánh. Phòng lập phiếu mua hàng VPP, trình ký và tiếp nhận xử lý mua hàng.'),
                    p_now);
            END IF;

            UPDATE `vpp_estimates`
            SET `department_id` = v_hc, `store_department_id` = v_store
            WHERE `department_id` = v_store;

            UPDATE `vpp_estimates`
            SET `store_department_id` = v_store
            WHERE `department_id` = v_hc AND `store_department_id` IS NULL;
        END IF;
    END LOOP store_loop;

    COMMIT;
END $$

-- -----------------------------------------------------------------------------
-- BƯỚC 3: Quyền
--   - estimate_vpp_tracking đổi tên: HC-Kho VPP xác nhận hoàn thành khi nhận hàng
--   - quyền mới estimate_vpp_store_check: HC-Kho VPP kiểm tra tồn phiếu mua hàng VPP, gán cho các vai trò
--     đang giữ estimate_vpp_tracking (chỉ lúc vừa tạo quyền)
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS wms_20261216_permissions $$
CREATE PROCEDURE wms_20261216_permissions(IN p_now DATETIME)
BEGIN
    DECLARE v_track BIGINT UNSIGNED;
    DECLARE v_id BIGINT UNSIGNED;

    SELECT MIN(`id`) INTO v_track FROM `permissions` WHERE `name` = 'estimate_vpp_tracking';

    IF v_track IS NOT NULL THEN
        UPDATE `permissions`
        SET `display_name` = 'Xác Nhận Hoàn Thành Mua Hàng VPP',
            `description` = CONCAT(
                'HC-Kho VPP xác nhận đã nhận hàng của phiếu mua hàng VPP đã duyệt: nút Hoàn thành / Hoàn tác từng VPP ở trang chi tiết phiếu, mở từ màn Mua Hàng VPP khi đang chọn phòng giữ kho VPP.',
                CHAR(10),
                'Lưu ý: nhập kho vẫn làm ở màn Nhập VPP; bấm Hoàn thành sau khi đã nhận hàng và nhập kho. Ở phòng Hành Chính quyền này dùng để huỷ VPP không mua của phiếu đã duyệt.'
            ),
            `updated_at` = p_now
        WHERE `id` = v_track;

        IF NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'estimate_vpp_store_check') THEN
            INSERT INTO `permissions` (`permission_group`, `parent_id`, `name`, `display_name`, `description`, `created_at`, `updated_at`)
            SELECT
                p.`permission_group`,
                NULL,
                'estimate_vpp_store_check',
                'Kiểm Tra Tồn Phiếu Mua Hàng VPP',
                CONCAT(
                    'HC-Kho VPP kiểm tra phiếu mua hàng VPP phòng Hành Chính gửi sang: sửa số lượng từng VPP theo tình hình tồn kho và bấm "Đã kiểm tra" ở trang chi tiết phiếu, mở từ màn Mua Hàng VPP khi đang chọn phòng giữ kho VPP.',
                    CHAR(10),
                    'Lưu ý: phòng Hành Chính chỉ trình ký được phiếu đã được kho kiểm tra. Hành Chính sửa VPP sau khi kho kiểm tra thì phải gửi kho kiểm tra lại.'
                ),
                p_now,
                p_now
            FROM `permissions` p
            WHERE p.`id` = v_track;
            SET v_id = LAST_INSERT_ID();

            INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`)
            SELECT rp.`role_id`, v_id FROM `role_permission` rp WHERE rp.`permission_id` = v_track;
        END IF;
    END IF;
END $$

DELIMITER ;


-- -----------------------------------------------------------------------------
-- BƯỚC 0: dừng ở đây nếu chưa chạy update_20261215.sql
-- -----------------------------------------------------------------------------
CALL wms_20261216_check_prerequisite();


-- -----------------------------------------------------------------------------
-- BƯỚC 1: Cột mới
--   vpp_estimates: phòng kho kiểm tra, tháng tổng hợp nguồn, trạng thái kho kiểm tra (NULL / pending / checked)
--   vpp_estimate_item_amounts.proposed_amount: số HC đề xuất trước khi kho sửa
--   vpp_estimate_items.fulfilled_by: người kho xác nhận hoàn thành
-- -----------------------------------------------------------------------------
CALL wms_20261216_add_column('vpp_estimates', 'store_department_id', 'BIGINT UNSIGNED NULL DEFAULT NULL AFTER `department_id`');
CALL wms_20261216_add_column('vpp_estimates', 'source_month', 'VARCHAR(7) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER `year`');
CALL wms_20261216_add_column('vpp_estimates', 'store_check_status', 'VARCHAR(20) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER `app_status`');
CALL wms_20261216_add_column('vpp_estimates', 'store_check_sent_by', 'VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER `store_check_status`');
CALL wms_20261216_add_column('vpp_estimates', 'store_check_sent_at', 'DATETIME NULL DEFAULT NULL AFTER `store_check_sent_by`');
CALL wms_20261216_add_column('vpp_estimates', 'store_checked_by', 'VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER `store_check_sent_at`');
CALL wms_20261216_add_column('vpp_estimates', 'store_checked_at', 'DATETIME NULL DEFAULT NULL AFTER `store_checked_by`');
CALL wms_20261216_add_column('vpp_estimate_item_amounts', 'proposed_amount', 'DECIMAL(15,4) NULL DEFAULT NULL AFTER `amount`');
CALL wms_20261216_add_column('vpp_estimate_items', 'fulfilled_by', 'VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER `fulfilled_date`');


-- BƯỚC 2 + 3
CALL wms_20261216_move_purchaser(@wms_now);

CALL wms_20261216_permissions(@wms_now);


-- -----------------------------------------------------------------------------
-- BƯỚC 4: Ghi nhận migration vào bảng migrations (để php artisan migrate không chạy lại)
-- -----------------------------------------------------------------------------
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch
FROM (
    SELECT '2026_12_15_090000_vpp_purchase_by_hc_with_store_check' AS migration
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);


-- Dọn thủ tục phụ
DROP PROCEDURE IF EXISTS wms_20261216_check_prerequisite;
DROP PROCEDURE IF EXISTS wms_20261216_add_column;
DROP PROCEDURE IF EXISTS wms_20261216_department_history;
DROP PROCEDURE IF EXISTS wms_20261216_move_purchaser;
DROP PROCEDURE IF EXISTS wms_20261216_permissions;


-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY (kết quả mong đợi ghi bên cạnh)
-- -----------------------------------------------------------------------------
SELECT id, name, shortName, purchasing_key, is_vpp_store
FROM `deparments` WHERE is_vpp_store = 1 OR shortName = 'HC';               -- HC-Kho VPP: purchasing_key NULL; HC: admin
SELECT COUNT(*) AS phieu_vpp_con_o_kho FROM `vpp_estimates` e
JOIN `deparments` d ON d.id = e.department_id WHERE d.is_vpp_store = 1;     -- 0
SELECT p.name, p.display_name, COUNT(rp.role_id) AS so_vai_tro FROM `permissions` p
LEFT JOIN `role_permission` rp ON rp.permission_id = p.id
WHERE p.name IN ('estimate_vpp_store_check', 'estimate_vpp_tracking') GROUP BY p.id, p.name, p.display_name; -- 2 dòng, cùng số vai trò
SELECT COUNT(*) AS da_ghi_migration FROM `migrations`
WHERE migration = '2026_12_15_090000_vpp_purchase_by_hc_with_store_check'; -- 1
