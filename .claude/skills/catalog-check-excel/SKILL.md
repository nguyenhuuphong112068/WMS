---
name: catalog-check-excel
description: File Excel "Kiểm tra danh mục" hoá chất / chất chuẩn gửi các bộ phận tự kiểm tra (KiemTra_DanhMuc_HoaChat_NM2.xlsx, KiemTra_DanhMuc_ChatChuan_NM1.xlsx…) - dựng file từ DB wms / wms_nm1 + dữ liệu CMS 3.0 / SMS 2.0, lưu BẢN GỐC, và SO SÁNH file bộ phận gửi lại với bản gốc để thấy ô nào bị sửa, dòng thêm / xoá, kết quả Đúng / Sai / Không dùng nữa. Dùng khi người dùng đưa lại file kiểm tra danh mục đã điều chỉnh, hỏi bộ phận đã sửa gì, muốn tạo lại / phát hành lại file kiểm tra, hoặc áp các điều chỉnh vào danh mục.
---

# File Excel kiểm tra danh mục HC / CC

## Bản đã phát hành

Thư mục bản gốc: `C:\WMS_db_backups\KiemTraDanhMuc\`

| Thư mục | Nội dung |
|---|---|
| `NM2-20261203-1314\` | HC + CC nhà máy 2 (DB `wms`): sheet DM Công ty, QC-B1 (id 20), QC-B2 (id 9), PTPT (id 10). `.xlsx` = đúng file phát hành, `.json` = giá trị từng ô, `du_lieu_nguon.json` = đầu ra extract |
| `NM1-20261203-1315\` | HC + CC nhà máy 1 (DB `wms_nm1`): DM Công ty, KTCL (id 15) - sheet phòng dựng từ Access vì wms_nm1 chưa có danh mục phòng |
| `_ban_02-12_khong_ma_dong\` | 4 file phát hành đầu tiên (02/12/2026), chưa có mã dòng / _meta. Giá trị y hệt bản 03/12 (đã so: 0 khác biệt) → so với bản gốc 03/12 được, ghép theo Mã danh mục |

Mỗi file có: cột ẩn cuối bảng **"Mã dòng (không sửa)"** (`HC|cat|<chemical_categories.id>`, `HC|dept|<department_id>|<category_id>`, dòng chưa có trên WMS `HC|dept|<dept>|A:<mã Access>`; CC tương tự với standard_*), sheet ẩn hẳn **`_meta`** (version, kind HC/CC, plant, db, created), 3 cột nền vàng cho bộ phận điền: Kết quả kiểm tra (Đúng / Sai / Không dùng nữa), Nội dung cần sửa, Người kiểm tra.

## So sánh file gửi lại

```
python .claude/skills/catalog-check-excel/scripts/compare_check_xlsx.py "<file1.xlsx>" ["<file2.xlsx>" …] [--out <thư mục>] [--snapshot <bản gốc .json>]
```

- Tự tìm bản gốc theo `_meta`; file không có `_meta` → bản gốc mới nhất cùng tên file (tên có thêm đuôi `_QC-B1`, `(1)`, `da sua` vẫn nhận), hoặc `--snapshot`.
- Ghép dòng theo Mã dòng → không có thì Mã danh mục (+ mã cũ ở sheet phòng). Chịu được sắp xếp / lọc / chèn / xoá dòng, thêm cột, đổi tên sheet (nhận theo tiêu đề A1).
- So giá trị đã chuẩn hoá (rỗng = None, gom khoảng trắng, "150" = 150, "1,234.5" = 1234.5).
- Ra cạnh file (hoặc `--out`): `<tên>_SoSanh_<giờ>.xlsx` - sheet Tổng hợp, Ô thay đổi (gốc → mới), Kết quả kiểm tra, Dòng thêm mới, Dòng bị xoá, Cảnh báo - và `.json` cùng nội dung.
- Báo cáo cho người dùng: số liệu Tổng hợp + liệt kê ô sửa / dòng Sai theo bộ phận. Đã thử (03/12/2026) với file giả lập sắp xếp ngược + sửa ô + thêm/xoá dòng + thêm cột: bắt đúng hết, không báo nhầm.

## Áp điều chỉnh vào CSDL (chưa có script)

- Chỉ áp sau khi người dùng duyệt từng nhóm thay đổi; sao lưu bảng trước (mysqldump `C:\WMS_db_backups`).
- Mã dòng cho biết bảng + id: `HC|cat|id` → chemical_categories (+ chemical_category_histories "Cập nhật"), `HC|dept|dept|cat` → chemical_department_categories, `A:<mã>` → dòng chưa có trên WMS (cần nạp bằng skill cms3-access-import / sms2-access-import). CC: standard_categories / standard_department_categories.
- Cột là chữ hiển thị (tên NSX, ĐVT, định khu "Kho / Tủ / Cột / Tầng / ô") → tra ngược ra id; giá trị không khớp dữ liệu gốc thì hỏi lại.
- Mã danh mục trên local đã đánh lại 02/12/2026 (server còn mã cũ) - áp lên server phải theo id, không theo mã.

## Dựng lại / phát hành bản mới

1. Xuất Access: bước 0 của `cms3-access-import` và `sms2-access-import` với `-Departments QC1,QC2,QC,AD` (thư mục scratchpad).
2. `php scripts/extract_check.php <cms3 dir> <sms2 dir> <out.json> "QC1:20,QC2:9,AD:10"` (DB wms) và `DB_DATABASE=wms_nm1 php … "QC:15"`.
3. `python scripts/build_check_xlsx.py <out.json> <thư mục xuất> NM2|NM1 C:\WMS_db_backups\KiemTraDanhMuc` → 2 file + bản gốc `<NMx>-<yyyymmdd-hhmm>\*.json`.
4. Tính lại công thức bằng Excel COM (máy không có LibreOffice): `$x=New-Object -ComObject Excel.Application; $wb=$x.Workbooks.Open($f); $x.CalculateFull(); $wb.Save(); $x.Quit()`; rồi CHÉP file .xlsx vào thư mục bản gốc và Desktop.
5. Không ghi đè bản phát hành cũ: mỗi lần dựng là một thư mục phiên bản mới; bộ phận gửi lại file bản nào thì `_meta` trỏ đúng bản đó.

Bẫy: openpyxl `ws.cell(r, c, value=None)` KHÔNG xoá ô (bỏ qua None) - muốn xoá dùng `ws.cell(r, c).value = None`. File đang mở trong Excel (có `~$…xlsx`) thì không ghi đè được.
