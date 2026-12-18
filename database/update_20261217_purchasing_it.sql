-- 17/12/2026: khôi phục Bộ phận mua hàng IT + lựa chọn "Không mua hàng (tự làm)" cho DM Vật Tư.
-- Chỉ là dữ liệu: gắn khoá mua hàng 'it' cho phòng IT (nếu có và chưa gắn khoá). Chạy được nhiều lần.
-- material_categories.purchasing_department đã là varchar nên nhận 'it' / 'none' không cần đổi cấu trúc.
UPDATE deparments SET purchasing_key = 'it', updated_at = NOW()
WHERE shortName = 'IT' AND purchasing_key IS NULL;
SELECT id, shortName, purchasing_key FROM deparments WHERE purchasing_key IS NOT NULL;
