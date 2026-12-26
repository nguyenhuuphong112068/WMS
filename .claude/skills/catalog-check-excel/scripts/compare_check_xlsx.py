"""So sánh file Excel kiểm tra danh mục mà bộ phận gửi lại với BẢN GỐC đã lưu lúc phát hành.

python compare_check_xlsx.py <file đã sửa.xlsx> [<file 2> ...] [--snapshot <bản gốc .json>] [--root <thư mục bản gốc>] [--out <thư mục báo cáo>]

- Bản gốc tìm theo sheet ẩn "_meta" (mã phiên bản) trong file; file không có _meta (bản phát hành 02/12/2026 trước khi có
  mã dòng) -> lấy bản gốc mới nhất cùng tên file, hoặc chỉ định --snapshot.
- Ghép dòng theo cột ẩn "Mã dòng (không sửa)"; thiếu thì theo Mã danh mục (+ mã cũ ở sheet phòng).
- Ra: <tên file>_SoSanh_<giờ>.xlsx (Tổng hợp, Ô thay đổi, Kết quả kiểm tra, Dòng thêm mới, Dòng bị xoá, Cảnh báo)
  + <tên file>_SoSanh_<giờ>.json (cùng nội dung, để script áp vào CSDL đọc).
"""
import glob
import json
import os
import re
import sys
from datetime import datetime

from openpyxl import Workbook, load_workbook
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.utils import get_column_letter

KEY_HEADER = 'Mã dòng (không sửa)'
DEFAULT_ROOT = r'Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\KiemTraDanhMuc'


def norm_header(h):
    return re.sub(r'\s+', ' ', str(h)).strip() if h is not None else ''


def norm(v):
    """Chuẩn hoá giá trị ô để so: rỗng -> None, chuỗi gom khoảng trắng, số dạng chữ -> số."""
    if v is None:
        return None
    if isinstance(v, bool):
        return v
    if isinstance(v, (int, float)):
        return float(v)
    s = re.sub(r'\s+', ' ', str(v).replace('\u200b', '')).strip()
    if s == '':
        return None
    t = s.replace(',', '') if re.fullmatch(r'-?\d{1,3}(,\d{3})+(\.\d+)?', s) else s
    try:
        return float(t)
    except ValueError:
        return s


def same(a, b):
    a, b = norm(a), norm(b)
    if isinstance(a, float) and isinstance(b, float):
        return abs(a - b) <= 1e-9 * max(1.0, abs(a), abs(b))
    return a == b


def show(v):
    if isinstance(v, float) and v.is_integer():
        return int(v)
    return v


def read_meta(wb):
    if '_meta' not in wb.sheetnames:
        return {}
    ws = wb['_meta']
    return {str(r[0].value): r[1].value for r in ws.iter_rows(min_row=1, max_col=2) if r[0].value}


def find_snapshot(path, meta, root, forced):
    if forced:
        return forced
    base = os.path.splitext(os.path.basename(path))[0]
    base = re.sub(r'(_SoSanh.*|\s*\(\d+\)|[-_ ]?(QC-?B\d|PTPT|KTCL|sua|da ?sua|edited).*)$', '', base, flags=re.I)
    base = re.sub(r'[-_ ]\d{8}.*$', '', base)  # bỏ ngày phát hành trong tên file (KiemTra_..._NM2_20261204)
    if meta.get('version'):
        cands = glob.glob(os.path.join(root, meta['version'], '*.json'))
        cands = [c for c in cands if json.load(open(c, encoding='utf-8')).get('kind') == meta.get('kind')]
        if cands:
            return cands[0]
    cands = sorted(glob.glob(os.path.join(root, '*', base + '.json')))
    if not cands:
        raise SystemExit(f'Không tìm thấy bản gốc cho {path} (đặt --snapshot)')
    return cands[-1]


def locate_header(ws, wanted):
    for r in range(1, 16):
        heads = {norm_header(c.value): c.column for c in ws[r] if c.value is not None}
        if 'STT' in heads and 'Mã danh mục' in heads:
            return r, heads
    return None, {}


def compare(path, snap_file, out_dir):
    wb = load_workbook(path, data_only=True)
    meta = read_meta(wb)
    snap = json.load(open(snap_file, encoding='utf-8'))
    stamp = datetime.now().strftime('%Y%m%d-%H%M')
    base = os.path.splitext(os.path.basename(path))[0]
    out_xlsx = os.path.join(out_dir, f'{base}_SoSanh_{stamp}.xlsx')

    changes, results, added, deleted, warns, summary = [], [], [], [], [], []
    if meta.get('version') and meta['version'] != snap['version']:
        warns.append(['', f'File mang phiên bản {meta["version"]} nhưng so với bản gốc {snap["version"]}'])
    if not meta:
        warns.append(['', 'File không có sheet _meta (bản phát hành cũ hoặc đã chép sang file khác) - ghép dòng theo Mã danh mục'])

    used_sheets = set()
    for s in snap['sheets']:
        ws = None
        if s['name'] in wb.sheetnames:
            ws = wb[s['name']]
        else:
            for cand in wb.worksheets:
                if norm_header(cand['A1'].value) == norm_header(s['title']):
                    ws = cand
                    warns.append([s['name'], f'Sheet đã đổi tên thành "{cand.title}"'])
                    break
        if ws is None:
            warns.append([s['name'], 'Không thấy sheet trong file gửi lại - bỏ qua'])
            continue
        used_sheets.add(ws.title)
        hr, heads = locate_header(ws, s['columns'])
        if not hr:
            warns.append([s['name'], 'Không tìm thấy dòng tiêu đề (STT / Mã danh mục) - bỏ qua'])
            continue
        cols = [c for c in s['columns'] if c in heads]
        for c in s['columns']:
            if c not in heads:
                warns.append([s['name'], f'Thiếu cột "{c}" (bị xoá / đổi tên) - không so cột này'])
        extra = [h for h in heads if h not in s['columns'] and h not in ('STT', KEY_HEADER)]
        for h in extra:
            warns.append([s['name'], f'Cột thêm mới "{h}" - giá trị được liệt kê ở "Ô thay đổi"'])
        name_col = next((c for c in s['columns'] if c.startswith('Tên ')), None)
        old_col = next((c for c in s['columns'] if c.startswith('Mã CMS') or c.startswith('Mã SMS')), None)
        inputs = s['input_columns']

        by_key = {r['key']: r for r in s['rows']}
        by_fb = {}
        for r in s['rows']:
            by_fb.setdefault(r['fallback'], []).append(r)
        seen = set()
        n_rows = n_changed_rows = n_cells = 0
        cnt = {'Đúng': 0, 'Sai': 0, 'Không dùng nữa': 0}

        # Cột ẩn "Mã dòng" có thể không đi theo khi bộ phận sắp xếp một vùng chọn (chỉ các cột hiện).
        # Dòng mà Mã dòng trỏ tới bản ghi khác cả Mã danh mục lẫn mã cũ => khoá lệch, ghép theo dữ liệu.
        def key_misaligned(orig, get):
            idc = [c for c in ('Mã danh mục', old_col) if c and c in heads]
            return bool(idc) and all(not same(orig['values'].get(c), get(c)) for c in idc)
        n_key = n_bad = 0
        for row in ws.iter_rows(min_row=hr + 1):
            get = lambda h: row[heads[h] - 1].value if h in heads and heads[h] - 1 < len(row) else None
            o = by_key.get(norm(get(KEY_HEADER)))
            if o is not None:
                n_key += 1
                n_bad += key_misaligned(o, get)
        ignore_key = n_key > 0 and n_bad > max(3, n_key * 0.05)
        if ignore_key:
            warns.append([s['name'], f'Cột "{KEY_HEADER}" bị lệch ở {n_bad}/{n_key} dòng (sắp xếp không kèm cột ẩn) - ghép dòng theo Mã danh mục / mã cũ'])

        for row in ws.iter_rows(min_row=hr + 1):
            get = lambda h: row[heads[h] - 1].value if h in heads and heads[h] - 1 < len(row) else None
            vals = {h: get(h) for h in heads}
            if all(norm(v) is None for h, v in vals.items() if h not in ('STT',)):
                continue
            n_rows += 1
            excel_row = row[0].row
            key = norm(get(KEY_HEADER))
            orig = by_key.get(key) if isinstance(key, str) else None
            if orig is not None and (ignore_key or key_misaligned(orig, get)):
                orig = None
            if orig is None:
                fb = '|'.join(str(show(norm(get(h))) or '') for h in s['fallback_columns'])
                cands = [r for r in by_fb.get(fb, []) if r['key'] not in seen]
                orig = cands[0] if len(cands) >= 1 else None
            if orig is not None and orig['key'] in seen:
                orig = None
            ident = {'Mã danh mục': show(norm(get('Mã danh mục'))), 'Mã cũ': show(norm(get(old_col))) if old_col else None,
                     'Tên': show(norm(get(name_col))) if name_col else None}
            inp = {h: show(norm(get(h))) for h in inputs}
            res = inp.get('Kết quả kiểm tra')
            if res in cnt:
                cnt[res] += 1
            if orig is None:
                other = '; '.join(f'{h}: {show(norm(v))}' for h, v in vals.items()
                                  if h not in ('STT', KEY_HEADER, 'Mã danh mục', old_col, name_col) and h not in inputs and norm(v) is not None)
                added.append([s['name'], excel_row, ident['Mã danh mục'], ident['Mã cũ'], ident['Tên'], other] + [inp.get(h) for h in inputs])
                continue
            seen.add(orig['key'])
            row_changes = 0
            for h in cols + extra:
                if h in inputs or h == 'STT':
                    continue
                before = orig['values'].get(h)
                after = get(h)
                if not same(before, after):
                    row_changes += 1
                    changes.append([s['name'], orig['key'], orig['values'].get('Mã danh mục'),
                                    orig['values'].get(old_col) if old_col else None,
                                    orig['values'].get(name_col) if name_col else None, h,
                                    show(norm(before)), show(norm(after))] + [inp.get(h2) for h2 in inputs] + [excel_row])
            n_cells += row_changes
            n_changed_rows += 1 if row_changes else 0
            if any(v is not None for v in inp.values()) or row_changes:
                results.append([s['name'], orig['key'], orig['values'].get('Mã danh mục'),
                                orig['values'].get(old_col) if old_col else None,
                                orig['values'].get(name_col) if name_col else None] + [inp.get(h) for h in inputs] + [row_changes, excel_row])
        for r in s['rows']:
            if r['key'] not in seen:
                deleted.append([s['name'], r['key'], r['values'].get('Mã danh mục'), r['values'].get(old_col) if old_col else None,
                                r['values'].get(name_col) if name_col else None])
        summary.append([s['name'], len(s['rows']), n_rows, n_changed_rows, n_cells,
                        sum(1 for a in added if a[0] == s['name']), sum(1 for d in deleted if d[0] == s['name']),
                        cnt['Đúng'], cnt['Sai'], cnt['Không dùng nữa'], n_rows - sum(cnt.values())])
    for t in wb.sheetnames:
        if t not in used_sheets and t != '_meta':
            warns.append([t, 'Sheet thêm mới trong file gửi lại - không so'])

    # ---- Báo cáo ----
    rep = Workbook()
    F = Font(name='Arial', size=10)
    FB = Font(name='Arial', size=10, bold=True, color='FFFFFF')
    FILL = PatternFill('solid', fgColor='2E75B6')

    def table(ws, title, header, rows, widths):
        ws['A1'] = title
        ws['A1'].font = Font(name='Arial', size=12, bold=True, color='1F4E79')
        for ci, h in enumerate(header, start=1):
            c = ws.cell(row=3, column=ci, value=h)
            c.font, c.fill = FB, FILL
            c.alignment = Alignment(wrap_text=True, vertical='center')
            ws.column_dimensions[get_column_letter(ci)].width = widths[ci - 1] if ci - 1 < len(widths) else 14
        for ri, r in enumerate(rows, start=4):
            for ci, v in enumerate(r, start=1):
                c = ws.cell(row=ri, column=ci, value=v)
                c.font = F
                c.alignment = Alignment(wrap_text=True, vertical='top')
        ws.freeze_panes = 'A4'
        if rows:
            ws.auto_filter.ref = f'A3:{get_column_letter(len(header))}{3 + len(rows)}'

    ws = rep.active
    ws.title = 'Tổng hợp'
    table(ws, f'SO SÁNH {os.path.basename(path)} với bản gốc {snap["version"]} ({snap["file"]})',
          ['Sheet', 'Dòng bản gốc', 'Dòng file gửi lại', 'Dòng có sửa ô', 'Số ô sửa', 'Dòng thêm mới', 'Dòng bị xoá',
           'Đúng', 'Sai', 'Không dùng nữa', 'Chưa kiểm tra'], summary, [16] + [12] * 10)
    ws['A2'] = f'File: {path}   |   Bản gốc: {snap_file}'
    ws['A2'].font = Font(name='Arial', size=9, italic=True)
    inputs = snap['sheets'][0]['input_columns']
    table(rep.create_sheet('Ô thay đổi'), 'Ô bị sửa so với bản gốc (Giá trị gốc → Giá trị mới)',
          ['Sheet', 'Mã dòng', 'Mã danh mục', 'Mã cũ', 'Tên', 'Cột', 'Giá trị gốc', 'Giá trị mới'] + inputs + ['Dòng Excel'],
          changes, [12, 22, 12, 12, 40, 20, 30, 30, 14, 30, 16, 9])
    table(rep.create_sheet('Kết quả kiểm tra'), 'Dòng bộ phận đã điền kết quả hoặc sửa ô',
          ['Sheet', 'Mã dòng', 'Mã danh mục', 'Mã cũ', 'Tên'] + inputs + ['Số ô sửa trực tiếp', 'Dòng Excel'],
          results, [12, 22, 12, 12, 40, 14, 40, 16, 10, 9])
    table(rep.create_sheet('Dòng thêm mới'), 'Dòng bộ phận thêm (không có trong bản gốc)',
          ['Sheet', 'Dòng Excel', 'Mã danh mục', 'Mã cũ', 'Tên', 'Các ô khác'] + inputs, added, [12, 9, 12, 12, 40, 60, 14, 40, 16])
    table(rep.create_sheet('Dòng bị xoá'), 'Dòng có trong bản gốc nhưng không còn trong file gửi lại',
          ['Sheet', 'Mã dòng', 'Mã danh mục', 'Mã cũ', 'Tên'], deleted, [12, 22, 12, 12, 50])
    table(rep.create_sheet('Cảnh báo'), 'Cảnh báo cấu trúc file', ['Sheet', 'Nội dung'], warns, [16, 100])
    rep.save(out_xlsx)
    json.dump({'file': path, 'snapshot': snap_file, 'version': snap['version'], 'kind': snap['kind'], 'plant': snap['plant'],
               'db': snap['db'], 'summary': summary, 'changes': changes, 'results': results, 'added': added,
               'deleted': deleted, 'warnings': warns},
              open(out_xlsx[:-5] + '.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1, default=str)
    print(f'{os.path.basename(path)} <-> {snap["version"]}: {len(changes)} ô sửa, {len(results)} dòng có kết quả/sửa, '
          f'{len(added)} dòng thêm, {len(deleted)} dòng xoá, {len(warns)} cảnh báo -> {out_xlsx}')
    return out_xlsx


def main(argv):
    files, forced, root, out = [], None, DEFAULT_ROOT, None
    it = iter(argv)
    for a in it:
        if a == '--snapshot':
            forced = next(it)
        elif a == '--root':
            root = next(it)
        elif a == '--out':
            out = next(it)
        else:
            files.append(a)
    if not files:
        raise SystemExit(__doc__)
    for f in files:
        meta = read_meta(load_workbook(f, read_only=True))
        compare(f, find_snapshot(f, meta, root, forced), out or os.path.dirname(os.path.abspath(f)))


if __name__ == '__main__':
    if hasattr(sys.stdout, 'reconfigure'):
        sys.stdout.reconfigure(encoding='utf-8')
    main(sys.argv[1:])
