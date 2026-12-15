"""Dựng 2 file Excel kiểm tra danh mục (Hoá chất, Chất chuẩn) cho 1 nhà máy + LƯU BẢN GỐC để so sánh sau.

python build_check_xlsx.py <data.json> <thư mục xuất> <NM1|NM2> <thư mục bản gốc> [--only=HC|CC --version=<mã phiên bản có sẵn>]

- Mỗi dòng có cột ẩn "Mã dòng (không sửa)" = key ổn định từ extract_check.php (id trong DB) -> sắp xếp / lọc /
  chèn / xoá dòng vẫn ghép đúng khi so sánh.
- Sheet ẩn hẳn (veryHidden) "_meta": mã phiên bản, loại, nhà máy, DB, ngày tạo -> compare_check_xlsx.py tự tìm bản gốc.
- Tên file: KiemTra_DanhMuc_<HoaChat|ChatChuan>_<NMx>_<yyyymmdd>.xlsx.
- Bản gốc: <thư mục bản gốc>/<mã phiên bản>/ gồm file .xlsx y hệt bản phát hành + KiemTra_DanhMuc_<..>_<NMx>.json (giá trị từng ô).
"""
import json
import os
import sys
from datetime import datetime

from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter
from openpyxl.worksheet.datavalidation import DataValidation

sys.stdout.reconfigure(encoding='utf-8')  # thư mục "Phần Mềm" trên ổ Z: không in được ở console cp1252
ARGS = [a for a in sys.argv[1:] if not a.startswith('--')]
OPTS = dict(a[2:].split('=', 1) for a in sys.argv[1:] if a.startswith('--') and '=' in a)
data_file, out_dir, plant, snap_root = ARGS[:4]
D = json.load(open(data_file, encoding='utf-8'))
NOW = datetime.now()
TODAY = NOW.strftime('%d/%m/%Y')
# --version=NM2-20261204-1112 --only=CC: dựng lại 1 file vào phiên bản đã có (file kia đang mở / đã phát hành)
VERSION = OPTS.get('version') or f'{plant}-{NOW.strftime("%Y%m%d-%H%M")}'
ONLY = OPTS.get('only', '').upper()

FONT = 'Arial'
F_BASE = Font(name=FONT, size=10)
F_BOLD = Font(name=FONT, size=10, bold=True)
F_TITLE = Font(name=FONT, size=14, bold=True, color='1F4E79')
F_GUIDE = Font(name=FONT, size=10, italic=True, color='404040')
F_HEAD = Font(name=FONT, size=10, bold=True, color='FFFFFF')
FILL_HEAD = PatternFill('solid', fgColor='2E75B6')
FILL_INPUT_HEAD = PatternFill('solid', fgColor='BF8F00')
FILL_INPUT = PatternFill('solid', fgColor='FFF2CC')
FILL_FLAG = PatternFill('solid', fgColor='FCE4D6')
FILL_SUM = PatternFill('solid', fgColor='DDEBF7')
THIN = Side(style='thin', color='BFBFBF')
BORDER = Border(left=THIN, right=THIN, top=THIN, bottom=THIN)
RESULTS = ['Đúng', 'Sai', 'Không dùng nữa']
CHECK_COLS = [('Kết quả kiểm tra', 'result', 14), ('Nội dung cần sửa', 'fix', 40), ('Người kiểm tra', 'checker', 18)]
KEY_HEADER = 'Mã dòng (không sửa)'
HEADER_ROW = 5


def build_sheet(ws, title, guide, cols, rows, fallback_headers, flag_key=None):
    """cols: [(tiêu đề, key, độ rộng, kiểu)] kiểu: 'text' | 'num' | 'wrap'. Trả về ảnh chụp sheet cho bản gốc."""
    all_cols = [('STT', '#', 6, 'num')] + cols + [(h, k, w, 'input') for h, k, w in CHECK_COLS] + [(KEY_HEADER, 'key', 30, 'key')]
    n = len(all_cols)
    last = get_column_letter(n)
    first_row = HEADER_ROW + 1
    last_row = HEADER_ROW + max(len(rows), 1)
    res_col = get_column_letter(n - 3)
    res_rng = f'{res_col}{first_row}:{res_col}{last_row}'
    stt_rng = f'A{first_row}:A{last_row}'

    ws['A1'] = title
    ws['A1'].font = F_TITLE
    ws['A2'] = guide
    ws['A2'].font = F_GUIDE
    ws['A2'].alignment = Alignment(wrap_text=True, vertical='top')
    ws.merge_cells(f'A2:{get_column_letter(n - 1)}2')
    ws.row_dimensions[2].height = 54
    ws['A3'] = (f'="Tổng số dòng: "&TEXT(COUNT({stt_rng}),"#,##0")'
                f'&"   |   Đã kiểm tra: "&TEXT(COUNTA({res_rng}),"#,##0")'
                f'&"   |   Đúng: "&TEXT(COUNTIF({res_rng},"Đúng"),"#,##0")'
                f'&"   |   Sai: "&TEXT(COUNTIF({res_rng},"Sai"),"#,##0")'
                f'&"   |   Không dùng nữa: "&TEXT(COUNTIF({res_rng},"Không dùng nữa"),"#,##0")'
                f'&"   |   Chưa kiểm tra: "&TEXT(COUNT({stt_rng})-COUNTA({res_rng}),"#,##0")')
    ws['A3'].font = F_BOLD
    ws['A3'].fill = FILL_SUM
    ws.merge_cells(f'A3:{get_column_letter(n - 1)}3')
    ws.row_dimensions[3].height = 20
    ws['A4'] = f'Phiên bản: {VERSION}'
    ws['A4'].font = Font(name=FONT, size=8, color='808080')

    for ci, (h, k, w, t) in enumerate(all_cols, start=1):
        c = ws.cell(row=HEADER_ROW, column=ci, value=h)
        c.font = F_HEAD
        c.fill = FILL_INPUT_HEAD if t == 'input' else FILL_HEAD
        c.alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
        c.border = BORDER
        ws.column_dimensions[get_column_letter(ci)].width = w
    ws.column_dimensions[last].hidden = True
    ws.row_dimensions[HEADER_ROW].height = 32

    snap_rows = []
    for ri, r in enumerate(rows):
        row = first_row + ri
        flagged = bool(flag_key and r.get(flag_key))
        values = {}
        for ci, (h, k, w, t) in enumerate(all_cols, start=1):
            if k == '#':
                v = ri + 1
            elif t == 'input':
                v = None
            else:
                v = r.get(k)
                if v == '' or v == []:
                    v = None
            c = ws.cell(row=row, column=ci, value=v)
            c.font = F_BASE
            c.border = BORDER
            if t == 'input':
                c.fill = FILL_INPUT
                c.alignment = Alignment(wrap_text=True, vertical='top')
            elif t == 'wrap':
                c.alignment = Alignment(wrap_text=True, vertical='top')
            elif t == 'num':
                c.alignment = Alignment(horizontal='right', vertical='top')
            else:
                c.alignment = Alignment(vertical='top')
            if flagged and t not in ('input', 'key'):
                c.fill = FILL_FLAG
            if t not in ('key',) and k != '#':
                values[h] = v
        snap_rows.append({'key': r['key'], 'fallback': '|'.join(str(values.get(h) or '') for h in fallback_headers),
                          'values': values})

    dv = DataValidation(type='list', formula1='"' + ','.join(RESULTS) + '"', allow_blank=True,
                        showErrorMessage=True, errorTitle='Kết quả kiểm tra', error='Chọn một trong: ' + ', '.join(RESULTS))
    ws.add_data_validation(dv)
    dv.add(res_rng)
    ws.freeze_panes = ws.cell(row=first_row, column=4)
    ws.auto_filter.ref = f'A{HEADER_ROW}:{last}{last_row}'
    ws.sheet_view.zoomScale = 90
    ws.page_setup.orientation = 'landscape'
    ws.page_setup.fitToWidth = 1
    ws.page_setup.fitToHeight = 0
    ws.sheet_properties.pageSetUpPr.fitToPage = True
    ws.print_title_rows = f'{HEADER_ROW}:{HEADER_ROW}'
    return {'name': ws.title, 'title': title, 'header_row': HEADER_ROW,
            'columns': [h for h, k, w, t in all_cols if t != 'key' and k != '#'],
            'input_columns': [h for h, k, w in CHECK_COLS], 'fallback_columns': fallback_headers, 'rows': snap_rows}


def guide_text(extra):
    return ('Cách kiểm tra: đọc từng dòng, điền 3 cột nền vàng. "Kết quả kiểm tra" chọn Đúng / Sai / Không dùng nữa; '
            'nếu Sai thì ghi giá trị đúng ở "Nội dung cần sửa" (ví dụ: Sai - "ĐVT đúng là ml; định khu Tủ 14 tầng D vị trí 4") '
            'hoặc sửa thẳng vào ô. Được sắp xếp / lọc / thêm dòng; KHÔNG xoá cột, không đổi tên sheet. '
            'Dòng nền cam: có trên phần mềm cũ nhưng chưa có trên WMS - xem cột "Tình trạng". ' + extra)


company = D['company']
src_note = f'Dữ liệu WMS ({D["db"]}) ngày {TODAY}.'
only_access = all(r['src'] == 'Access' for dp in D['chem']['depts'] for r in dp['rows'])
snap_dir = os.path.join(snap_root, VERSION)
os.makedirs(snap_dir, exist_ok=True)

for kind in ('chem', 'std'):
    if ONLY and ONLY != ('HC' if kind == 'chem' else 'CC'):
        continue
    is_chem = kind == 'chem'
    old = 'CMS 3.0' if is_chem else 'SMS 2.0'
    noun = 'HOÁ CHẤT' if is_chem else 'CHẤT CHUẨN'
    kind_code = 'HC' if is_chem else 'CC'
    wb = Workbook()
    ws = wb.active
    ws.title = 'DM Công ty'
    if is_chem:
        ccols = [('Mã danh mục', 'code', 12, 'text'), (f'Mã {old}', 'access', 14, 'wrap'), ('Tên hoá chất', 'name', 42, 'wrap'),
                 ('Thành phần (hoạt chất)', 'components', 34, 'wrap'), ('Số CAS', 'cas', 16, 'wrap'), ('Loại', 'type', 12, 'text'),
                 ('NSX (viết tắt)', 'mfr', 16, 'text'), ('Tên nhà sản xuất', 'mfr_name', 30, 'wrap'),
                 ('Nhóm NĐ 24/2026', 'groups', 16, 'wrap'), ('HC cấm', 'banned', 8, 'text'),
                 ('Cảnh báo an toàn', 'warnings', 28, 'wrap'), ('Điều kiện bảo quản', 'storage', 20, 'wrap'),
                 ('Tỉ trọng d (g/ml)', 'density', 10, 'num'), ('Trạng thái', 'status', 12, 'text'), ('Phòng dùng', 'used_by', 16, 'wrap')]
    else:
        ccols = [('Mã danh mục', 'code', 12, 'text'), (f'Mã {old}', 'access', 14, 'wrap'), ('Tên chuẩn', 'name', 46, 'wrap'),
                 ('Số CAS', 'cas', 16, 'wrap'), ('Nguồn gốc (NSX)', 'mfr', 18, 'text'), ('Tên nhà sản xuất', 'mfr_name', 30, 'wrap'),
                 ('Ver', 'version', 6, 'num'), ('Phân nhóm chuẩn', 'groups', 14, 'wrap'), ('Điều kiện bảo quản', 'storage', 20, 'wrap'),
                 ('Bảo quản (ghi chú gốc)', 'note', 24, 'wrap'), ('Tỉ trọng d (g/ml)', 'density', 10, 'num'),
                 ('Trạng thái', 'status', 12, 'text'), ('Phòng dùng', 'used_by', 18, 'wrap')]
    sheets = [build_sheet(ws, f'DANH MỤC {noun} CÔNG TY - {company}', guide_text(
        f'{src_note} "Mã {old}" là mã trên phần mềm cũ để đối chiếu. "Phòng dùng" = phòng có khai mã này.'),
        ccols, D[kind]['company'], ['Mã danh mục'])]
    sheets[0]['scope'] = {'type': 'company'}

    for dp in D[kind]['depts']:
        rows = dp['rows']
        if only_access:
            for r in rows:
                if r['remark'].startswith('Chưa khai ở danh mục phòng'):
                    r['remark'] = ''
        dcols = [('Mã danh mục', 'code', 12, 'text'), (f'Mã {old}', 'access', 14, 'wrap'),
                 ('Tên hoá chất' if is_chem else 'Tên chuẩn', 'name', 44, 'wrap')]
        dcols += [('Loại', 'type', 10, 'text'), ('NSX', 'mfr', 16, 'text')] if is_chem else \
                 [('Nguồn gốc (NSX)', 'mfr', 18, 'text'), ('Ver', 'version', 6, 'num')]
        dcols += [('ĐVT', 'unit', 8, 'text'),
                  ('Hạn dùng sau mở nắp (tháng)' if is_chem else 'Hạn dùng nội bộ (tháng)', 'shelf_life', 11, 'num'),
                  ('Định khu', 'location', 34, 'wrap'), ('Tồn tối thiểu', 'min', 10, 'num'), ('Tồn tối đa', 'max', 10, 'num'),
                  ('Tồn hiện tại', 'stock', 12, 'num'), ('Số lô còn tồn' if is_chem else 'Số ống còn tồn', 'lots', 9, 'num'),
                  ('Ghi chú', 'note', 20, 'wrap'), ('Trạng thái', 'status', 11, 'text'), ('Tình trạng', 'remark', 30, 'wrap')]
        if only_access:
            dsrc = (f'Phòng chưa có danh mục trên WMS: bảng này dựng từ {old} (danh mục phòng + tồn ngày {TODAY}), '
                    f'"Mã danh mục" là mã mới trên WMS {company}; mỗi mã {old} một dòng. Định khu ghi theo mã cũ.')
        else:
            dsrc = (f'{src_note} Tồn hiện tại tính trên WMS theo ĐVT của phòng. '
                    + ('Tồn tối thiểu / tối đa là số tạm lúc nạp dữ liệu - đề nghị ghi số đúng. ' if is_chem else ''))
        snap = build_sheet(wb.create_sheet(dp['short'][:31]), f'DANH MỤC {noun} PHÒNG {dp["short"]} - {dp["name"]}',
                           guide_text(dsrc), dcols, rows, ['Mã danh mục', f'Mã {old}'], flag_key='remark')
        snap['scope'] = {'type': 'department', 'department_id': dp['dept_id'], 'bp': dp['bp'], 'short': dp['short']}
        sheets.append(snap)

    meta = {'version': VERSION, 'kind': kind_code, 'plant': plant, 'db': D['db'], 'company': company,
            'created': NOW.strftime('%Y-%m-%d %H:%M:%S'), 'snapshot_dir': snap_dir}
    ms = wb.create_sheet('_meta')
    for i, (k, v) in enumerate(meta.items(), start=1):
        ms.cell(row=i, column=1, value=k)
        ms.cell(row=i, column=2, value=v)
    ms.sheet_state = 'veryHidden'

    base = f'KiemTra_DanhMuc_{"HoaChat" if is_chem else "ChatChuan"}_{plant}'
    xname = f'{base}_{NOW.strftime("%Y%m%d")}.xlsx'  # ngày phát hành trong tên file -> bộ phận không lẫn bản cũ
    fname = os.path.join(out_dir, xname)
    wb.save(fname)
    json.dump(dict(meta, file=xname, sheets=sheets),
              open(os.path.join(snap_dir, base + '.json'), 'w', encoding='utf-8'), ensure_ascii=False)
    print(fname, VERSION, [(s['name'], len(s['rows'])) for s in sheets])
