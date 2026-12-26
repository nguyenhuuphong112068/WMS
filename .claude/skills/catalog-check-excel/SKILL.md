---
name: catalog-check-excel
description: File Excel "Kiểm tra danh mục" hoá chất / chất chuẩn gửi các bộ phận tự kiểm tra (KiemTra_DanhMuc_HoaChat_NM2_20261204.xlsx, KiemTra_DanhMuc_ChatChuan_NM1_….xlsx…) - dựng file từ DB wms / wms_nm1 + dữ liệu CMS 3.0 / SMS 2.0, lưu BẢN GỐC, và SO SÁNH file bộ phận gửi lại với bản gốc để thấy ô nào bị sửa, dòng thêm / xoá, kết quả Đúng / Sai / Không dùng nữa. Dùng khi người dùng đưa lại file kiểm tra danh mục đã điều chỉnh, hỏi bộ phận đã sửa gì, muốn tạo lại / phát hành lại file kiểm tra, hoặc áp các điều chỉnh vào danh mục.
---

# File Excel kiểm tra danh mục HC / CC

## Nơi để file (người dùng chốt 04/12/2026)

- File phát hành cho bộ phận: `Z:\16. Phần Mềm\10. CMS\02. Data\DMHC_DMCC\` - CHỈ để bộ file đang dùng (4 file), không để bản cũ / bản gốc / báo cáo so sánh ở đây để người dùng không lấy nhầm.
- Bản gốc: `Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\KiemTraDanhMuc\<mã phiên bản>\`.
- Ổ C chỉ để code dev (c:\WMS) - không lưu file xuất / sao lưu ở C: hay Desktop.

## Bản đã phát hành

| Thư mục bản gốc | Nội dung |
|---|---|
| `NM2-20261204-1112\` | **ĐANG DÙNG** - HC + CC nhà máy 2 (DB `wms`): DM Công ty (HC 900, CC 3.688), QC-B1 (id 20; HC 708, CC 1.993), QC-B2 (id 9; 421 / 534), PTPT (id 10; 353 / 1.822) |
| `NM1-20261204-1113\` | **ĐANG DÙNG** - HC + CC nhà máy 1 (DB `wms_nm1`): DM Công ty (HC 611, CC 879), KTCL (id 15; HC 606, CC 901) - sheet phòng dựng từ Access vì wms_nm1 chưa có danh mục phòng |
| `NM2-20261203-1314\`, `NM1-20261203-1315\` | Thu hồi 04/12/2026 (người dùng xoá để khỏi dùng nhầm). Khác bản 04/12 chỉ ở số tồn / số lô (Access + WMS cập nhật) và XLD Agar thêm QC-B2 |
| `_ban_02-12_khong_ma_dong\` | Thu hồi - 4 file đầu tiên (02/12/2026) chưa có mã dòng / _meta; giá trị y hệt bản 03/12 |

Mỗi thư mục phiên bản: các `.xlsx` y hệt bản phát hành, `KiemTra_DanhMuc_<HoaChat|ChatChuan>_<NMx>.json` (giá trị từng ô), `du_lieu_nguon.json` (đầu ra extract).

Tên file phát hành: `KiemTra_DanhMuc_<HoaChat|ChatChuan>_<NMx>_<yyyymmdd>.xlsx` (ngày phát hành trong tên). Mỗi file có: cột ẩn cuối bảng **"Mã dòng (không sửa)"** (`HC|cat|<chemical_categories.id>`, `HC|dept|<department_id>|<category_id>`, dòng chưa có trên WMS `HC|dept|<dept>|A:<mã Access>`; CC tương tự với standard_*), sheet ẩn hẳn **`_meta`** (version, kind HC/CC, plant, db, created), dòng A4 "Phiên bản: …", 3 cột nền vàng cho bộ phận điền: Kết quả kiểm tra (Đúng / Sai / Không dùng nữa), Nội dung cần sửa, Người kiểm tra.

## So sánh file gửi lại

```
python .claude/skills/catalog-check-excel/scripts/compare_check_xlsx.py "<file1.xlsx>" ["<file2.xlsx>" …] [--out <thư mục>] [--snapshot <bản gốc .json>] [--root <thư mục bản gốc>]
```

- `--root` mặc định `Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\KiemTraDanhMuc`. Tự tìm bản gốc theo `_meta`; file không có `_meta` → bản gốc mới nhất cùng tên file (bỏ đuôi ngày `_20261204`, `_QC-B1`, `(1)`, `da sua`), hoặc `--snapshot`.
- Ghép dòng theo Mã dòng → không có thì Mã danh mục (+ mã cũ ở sheet phòng). Chịu được sắp xếp / lọc / chèn / xoá dòng, thêm cột, đổi tên sheet (nhận theo tiêu đề A1).
- So giá trị đã chuẩn hoá (rỗng = None, gom khoảng trắng, "150" = 150, "1,234.5" = 1234.5).
- Ra cạnh file (hoặc `--out`): `<tên>_SoSanh_<giờ>.xlsx` - sheet Tổng hợp, Ô thay đổi (gốc → mới), Kết quả kiểm tra, Dòng thêm mới, Dòng bị xoá, Cảnh báo - và `.json` cùng nội dung. File bộ phận gửi lại nằm trong DMHC_DMCC thì đặt `--out` ra thư mục khác (vd `04. WMS_db_backups\KiemTraDanhMuc\SoSanh\`) để DMHC_DMCC chỉ còn file đang dùng.
- Báo cáo cho người dùng: số liệu Tổng hợp + liệt kê ô sửa / dòng Sai theo bộ phận. Đã thử (03/12/2026) với file giả lập sắp xếp ngược + sửa ô + thêm/xoá dòng + thêm cột: bắt đúng hết, không báo nhầm. File vừa phát hành so với bản gốc của nó → 0 khác biệt (đã kiểm 04/12).

## Áp điều chỉnh vào CSDL (chưa có script)

- Chỉ áp sau khi người dùng duyệt từng nhóm thay đổi; sao lưu bảng trước vào `Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\` - dùng chuyển hướng bash `mysqldump … > "/z/16. Phần Mềm/10. CMS/04. WMS_db_backups/<tên>.sql"`; `--result-file=` với đường dẫn có chữ "Phần Mềm" lỗi Errcode 22.
- Mã dòng cho biết bảng + id: `HC|cat|id` → chemical_categories (+ chemical_category_histories "Cập nhật"), `HC|dept|dept|cat` → chemical_department_categories, `A:<mã>` → dòng chưa có trên WMS (cần nạp bằng skill cms3-access-import / sms2-access-import). CC: standard_categories / standard_department_categories.
- Cột là chữ hiển thị (tên NSX, ĐVT, định khu "Kho / Tủ / Cột / Tầng / ô") → tra ngược ra id; giá trị không khớp dữ liệu gốc thì hỏi lại.
- Mã danh mục trên local đã đánh lại 02/12/2026 (server còn mã cũ) - áp lên server phải theo id, không theo mã.

## Dựng lại / phát hành bản mới

1. Xuất Access vào scratchpad: `export_access.ps1` của `cms3-access-import` (`-Source "Z:\CMS_3.0_L.accdb"`) và `sms2-access-import` (`-Source "Z:\SMS_2.0_L.accdb"`), cùng `-Departments "QC1,QC2,QC,AD"`.
2. `php scripts/extract_check.php <cms3 dir> <sms2 dir> <out.json> "QC1:20,QC2:9,AD:10"` (DB wms) và `DB_DATABASE=wms_nm1 php … "QC:15"`.
3. `python scripts/build_check_xlsx.py <out.json> "Z:\16. Phần Mềm\10. CMS\02. Data\DMHC_DMCC" NM2|NM1 "Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\KiemTraDanhMuc"` → 2 file + bản gốc `<NMx>-<yyyymmdd-hhmm>\*.json`. Dựng lại 1 file vào phiên bản có sẵn (file kia đang mở / đã gửi): thêm `--only=HC|CC --version=<mã phiên bản>`.
4. Tính lại công thức bằng Excel COM (máy không có LibreOffice): `$x=New-Object -ComObject Excel.Application; $wb=$x.Workbooks.Open($f); $x.CalculateFull(); $wb.Save(); $x.Quit()`; rồi CHÉP các .xlsx + `du_lieu_nguon.json` vào thư mục bản gốc. Kiểm: openpyxl `data_only=True` không ô lỗi, `compare_check_xlsx.py` file mới ↔ bản gốc = 0 khác biệt.
5. Không ghi đè bản phát hành cũ: mỗi lần dựng là một thư mục phiên bản mới; bỏ file cũ khỏi DMHC_DMCC, ghi bản cũ là "Thu hồi" trong bảng trên.

Bẫy:
- Bộ phận chọn vùng các cột hiện rồi sắp xếp → cột ẩn "Mã dòng" KHÔNG đi theo (file HC NM1 26/12/2026: lệch cả 611 dòng DM Công ty). compare_check_xlsx.py tự phát hiện (Mã dòng trỏ tới bản ghi khác cả Mã danh mục lẫn mã cũ) → cảnh báo + ghép theo Mã danh mục / mã cũ.
- openpyxl `ws.cell(r, c, value=None)` KHÔNG xoá ô (bỏ qua None) - muốn xoá dùng `ws.cell(r, c).value = None`.
- File đang mở trong Excel (có `~$…xlsx`) thì không ghi đè được - người dùng hay mở ngay khi file vừa xuất hiện trong DMHC_DMCC (04/12 mở HoaChat_NM2 lúc script đang chạy → dùng `--only/--version` dựng nốt file còn lại).
- Console Windows là cp1252: in đường dẫn "Phần Mềm" phải `sys.stdout.reconfigure(encoding='utf-8')` (2 script đã có); chuỗi Python có `\1…` (Z:\16., \10.) phải là raw string, lệnh inline qua Bash tool có thể mất `\\` → ghi script ra file.
