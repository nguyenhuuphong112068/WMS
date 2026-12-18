-- 17/12/2026: Mua hàng VPP - tab "Danh sách VPP cần mua hàng" thay bằng tab "Tổng hợp đề nghị".
-- Khoá tab giữ 'watchlist' (quyền estimate_vpp_tab_watchlist, phân quyền giữ nguyên) - chỉ đổi tên + diễn giải.
-- Chạy cho cả NM1 + NM2, chạy lại được. Không đổi cấu trúc bảng. Chạy bằng: mysql --default-character-set=utf8mb4 <db> < file
SET NAMES utf8mb4;
UPDATE permissions SET
    display_name = 'Tab Tổng Hợp Đề Nghị',
    description = 'Xem tab Tổng hợp đề nghị ở Mua hàng VPP: đề nghị cấp phát VPP các phòng gửi kho VPP, gộp theo VPP và lọc theo ngày duyệt, so với tồn kho để ra số cần mua; tick chọn một hoặc nhiều VPP để lập nhanh phiếu mua hàng, xuất Excel. Lưu ý: chỉ phòng Hành Chính (bộ phận mua hàng VPP) thấy tab này.',
    updated_at = NOW()
WHERE name = 'estimate_vpp_tab_watchlist';
-- Ghi nhận migration (để php artisan migrate không chạy lại)
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch FROM (SELECT '2026_12_17_110000_rename_vpp_estimate_watchlist_tab_to_summary' AS migration) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);
SELECT name, display_name FROM permissions WHERE name = 'estimate_vpp_tab_watchlist';
