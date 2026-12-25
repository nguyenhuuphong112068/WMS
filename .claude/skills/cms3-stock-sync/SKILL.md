---
name: cms3-stock-sync
description: Cập nhật lại TỒN ĐẦU hoá chất trên WMS cho bằng tồn CMS 3.0 (Access, Z:\CMS_3.0_L.accdb) tại thời điểm chạy - trong giai đoạn bộ phận còn dùng CMS 3.0, chưa dùng web cho hoá chất. Cho nhà máy 2 (DB wms - QC1, QC2, AD) và nhà máy 1 (DB wms_nm1 - QC/KTCL). Ra 1 file SQL cập nhật tồn đầu (chạy được trên server và local) + 1 file Excel so sánh tồn web ↔ Access chia sheet theo bộ phận. Dùng khi người dùng nhắn "cập nhật tồn đầu hoá chất", "đồng bộ tồn HC với Access / CMS 3.0", "cho web khớp tồn Access", "so sánh tồn web và access" cho QC1 / QC2 / AD / QC NM1.
---

# Cập nhật tồn đầu hoá chất theo CMS 3.0

Người dùng chốt 25/12/2026: KHÔNG làm chức năng đồng bộ trên web. Khi cần, người dùng nhắn trong chat → chạy skill này. Mỗi lần chạy chỉ lấy **tồn tại thời điểm chạy** (không chép lịch sử xuất của Access) và **cập nhật tại chỗ, giữ mã xuất nhập web** (người dùng chốt 25/12/2026, không xoá hết rồi tạo lại):
- **1 mã XN Access = 1 mã xuất nhập web**, nối bằng "mã XN <Maxn>," trong ghi chú phiếu "Tồn đầu kỳ chuyển từ CMS 3.0" (cùng phòng).
- Lô Access còn tồn, đã có trên web → sửa số lượng (+ mã danh mục / hạn dùng / hạn dùng nội bộ / số lô nếu khác), giữ mã xuất nhập + định khu, ghi lịch sử "Cập nhật" (số lượng cũ → mới). Không đổi thì không đụng.
- Lô Access còn tồn, chưa có trên web → thêm phiếu nhập mới (mã xuất nhập mới).
- Phiếu web có mã XN mà Access không còn tồn → **xoá hẳn** (cả lịch sử). Khi người dùng đưa web vào dùng cho hoá chất thì thôi dùng skill này (SQL tự chặn nếu phòng đã có phiếu xuất / nhập trên web).

| Nhà máy | DB local | Bộ phận CMS 3.0 → phòng WMS |
|---|---|---|
| NM2 | `wms` | QC1 → 20 QC-B1, QC2 → 9 QC-B2, AD → 10 PTPT |
| NM1 | `wms_nm1` | QC → 15 KTCL - **CHƯA cập nhật** (chưa có danh mục HC chính thức, người dùng chốt 25/12/2026) |

## Chạy

```bash
bash .claude/skills/cms3-stock-sync/scripts/run_sync.sh <NM2|NM1|ALL> [--apply-local] [--no-export <thư mục JSON có sẵn>] [--nm1-ok]
```

- Người dùng nhắn "cập nhật tồn đầu" → chạy `NM2 --apply-local`; chỉ hỏi "so sánh" thì bỏ `--apply-local`. `ALL` hiện = chỉ NM2. NM1 bị chặn cho tới khi người dùng báo đã có danh mục HC chính thức cho NM1 → khi đó chạy `NM1 --nm1-ok` (lần đầu hỏi trước khi `--apply-local`, xem Trạng thái).
- Thời gian: ~1 phút xuất Access + ~1-2 phút mỗi nhà máy (sao chép DB để chạy thử).
- Ra ở `Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\TonDauHC_CMS3\<yyyymmdd-hhmm>\`:
  - `CapNhat_TonDau_HC_<NMx>_<stamp>.sql` - file để người dùng chạy trên server (chạy lại lần 2 không đổi gì): `mysql -u root -p --default-character-set=utf8mb4 <db> < file.sql` (backup trước).
  - `SoSanh_Ton_HC_Web_Access_<NMx>_<stamp>.xlsx` - Tổng hợp + `<BP> - Theo mã` + `<BP> - Theo lô` (+ `Không nạp được` nếu có). Cột "web trước" = DB local lúc chạy, "web sau" = sau khi chạy SQL (đo trên bản sao).
- `--apply-local`: backup DB local vào `04. WMS_db_backups\<db>_truoc_cap_nhat_ton_dau_hc_<stamp>.sql` rồi chạy SQL trên local.

Các bước trong `run_sync.sh`:
1. `export_access.ps1` (skill cms3-access-import) xuất QC1, QC2, AD, QC → `lots.json`, `dmhc_dept.json`, `ncc.json`… vào `%TEMP%\cms3_stock_sync\<stamp>\access`. Access dùng bảng LINK tới SQL Server nên số liệu là trực tiếp.
2. `state.php` chụp tồn web hiện tại (ChemicalStock::onHandByLot, khoá lô = "mã XN …" trong ghi chú).
3. `build_sync.php` sinh SQL + `access.json`.
4. Chạy thử SQL trên bản sao `<db>_sync_tmp` → `state.php` lần 2 → xoá bản sao. SQL lỗi thì dừng, không ghi gì.
5. `build_compare.py` dựng Excel; chép SQL + Excel lên Z:.

## Quy tắc (đã chốt)

- Mã H → mã danh mục: `cms3_category_of_access_code()` trên DB local (lịch sử danh mục "Thêm mới" Nạp từ CMS 3.0 / "Cập nhật" gộp thêm mã).
- SQL tra theo **mã danh mục (C…)** và id phòng trên DB đang chạy, không dùng id danh mục local → chạy được trên server khi danh mục server cùng mã với local. Server thiếu mã nào thì guard dừng ("Thieu ma danh muc") → phải đưa danh mục lên server trước (dump local hoặc script riêng).
- Lô Access còn tồn mà phòng chưa khai mã: SQL tự thêm dòng DM phòng (ĐVT = ĐVT Access, hạn dùng sau mở nắp = SNHD, không định khu, không ngưỡng; ghi chú "CMS 3.0: H…, định khu cũ …"). Mã H chưa có mã danh mục: KHÔNG nạp, liệt kê ở sheet "Không nạp được" → đề xuất người dùng thêm bằng `8_add_new_codes.php` (skill cms3-access-import, cần có hoạt chất khớp CAS), rồi chạy lại skill.
- ĐVT Access ≠ ĐVT phòng: quy đổi g↔mg, kg↔g, l↔ml (`SYNC_UNIT_FACTOR` trong `_common.php`); cặp khác (vd g vs ml, Gói vs ml) nạp nguyên số + ghi chú → báo người dùng sửa ĐVT phòng / tách mã (như 25/12: C00704 Gói, tách H0886 → C00906).
- Phiếu mới giống bước 3 của cms3-access-import: amount = tồn Access (đã quy đổi), ngày / người nhập gốc, chưa mở nắp → hạn dùng nội bộ trống, `check_result = passed`, định khu = định khu mặc định của dòng DM phòng, `created_by = 'Import CMS 3.0 (system)'`. Ghi chú KHÔNG ghi giờ cập nhật (để lô không đổi thì không bị sửa); giờ cập nhật nằm ở lịch sử phiếu.
- SQL dùng bảng tạm `_sync` (mọi lô Access), nối với `chemical_imports` bằng `SUBSTRING_INDEX(note,'mã XN ',-1)`; so chuỗi giữa bảng tạm và bảng thật bằng `BINARY` (local MariaDB và server MySQL 8 khác collation).
- Guard trong SQL (dừng, không ghi gì): DB không đúng nhà máy (id + shortName phòng), thiếu mã danh mục, phòng đã có `chemical_exports` / `chemical_export_drafts` / `chemical_balancings` / `chemical_quarantines` / `chemical_disposals` / phiếu chuyển, hoặc phiếu nhập do người dùng tạo. Gặp guard ở local mà đó là dữ liệu thử → hỏi người dùng có xoá dữ liệu thử không (skill không tự xoá).
- Cuối SQL kiểm: số lô + tổng tồn từng phòng = số Access (đã quy đổi); mọi phiếu tồn đầu đều nối được 1 lô Access; không mã XN nào ứng với 2 mã xuất nhập web. Sai thì dừng. `build_sync.php` cũng dừng nếu Access có 2 lô cùng mã XN trong 1 bộ phận.

## Trạng thái (25/12/2026)

- NM2: local `wms` đã nạp tồn đầu 25/12 sáng (sau khi làm lại danh mục theo file kiểm tra, xem ghi nhớ hc-catalog-check-apply-20261225). Lần chạy thử 12:51 (file ở `TonDauHC_CMS3\20261225-1251`): sửa 20 lô, thêm 4, xoá 1; QC1 1.309 / QC2 598 / AD 570 lô, giữ nguyên mã xuất nhập của mọi lô có sẵn, sau SQL 0 mã lệch; chạy SQL lần 2 → 0 thay đổi.
- NM1: CHƯA cập nhật - người dùng chốt 25/12/2026 NM1 chưa có danh mục HC chính thức. Khi có: local `wms_nm1` hiện CHƯA có danh mục phòng KTCL và chưa có tồn → lần chạy đầu SQL thêm ~347 dòng DM phòng (không định khu) + 535 lô; 4 mã H chưa có trong danh mục NM1 (H0227 Lactose monohydrate, H1084 Hydranal-Titrant 2, H0192 Hydranal Composite 5, H0213 HPTLC Silica gel 60 F254 Glass 20x10 cm) → cần thêm mã trước nếu muốn khớp đủ. Muốn có định khu theo Access thì dựng bằng `7_add_departments.php` (skill cms3-access-import) trước lần chạy đầu - hỏi người dùng.
- Server: SQL chỉ chạy được khi danh mục HC server cùng mã với local (server chưa nhận danh mục làm lại ngày 25/12).

## Bẫy

- So sánh `created_by` với biến người dùng (`@...`) lỗi "Illegal mix of collations" (biến người dùng mang collation kết nối) → so với chuỗi literal.
- PHP trên Windows nhận tham số đường dẫn tiếng Việt ("Phần Mềm") sai mã → script PHP / Python ghi vào thư mục tạm ASCII rồi `cp` lên Z:.
- Tiếng Việt qua `mysql -e` thành "?" → mọi SQL có tiếng Việt chạy từ file UTF-8.
