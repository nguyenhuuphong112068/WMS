# -*- coding: utf-8 -*-
"""File so sánh tồn hoá chất Web ↔ Access (CMS 3.0) cho 1 nhà máy, chia sheet theo bộ phận.

python build_compare.py <access.json> <before.json> <after.json> <out.xlsx>
  access.json : build_sync.php (lô Access + mã danh mục + số sẽ nạp)
  before.json : state.php trên DB hiện tại (web trước khi chạy SQL)
  after.json  : state.php trên DB tạm đã chạy thử SQL (web sau khi chạy SQL)
"""
import json, sys, collections
import openpyxl
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter

sys.stdout.reconfigure(encoding='utf-8')
A = json.load(open(sys.argv[1], encoding='utf-8'))
B = json.load(open(sys.argv[2], encoding='utf-8'))
F = json.load(open(sys.argv[3], encoding='utf-8'))
OUT = sys.argv[4]
NAMES = {'QC1': 'QC1 (QC-B1)', 'QC2': 'QC2 (QC-B2)', 'AD': 'AD (PTPT)', 'QC': 'QC (KTCL NM1)'}
BPS = [bp for bp in ['QC1', 'QC2', 'AD', 'QC'] if any(l['bp'] == bp for l in A['lots']) or bp in A['expect']]

HF = Font(name='Arial', bold=True, color='FFFFFF', size=10)
HFILL = PatternFill('solid', fgColor='2E7BC4')
BF = Font(name='Arial', size=10)
BB = Font(name='Arial', size=10, bold=True)
TF = Font(name='Arial', bold=True, size=13, color='1F5E9E')
RED = PatternFill('solid', fgColor='FDE2E1')
YEL = PatternFill('solid', fgColor='FFF2CC')
thin = Side(style='thin', color='BFBFBF')
BD = Border(left=thin, right=thin, top=thin, bottom=thin)
NUM = '#,##0.####'
EPS = 1e-6
wb = openpyxl.Workbook()
wb.remove(wb.active)


def sheet(title, heading, sub, headers, rows, widths, numcols=(), fills=None):
    ws = wb.create_sheet(title)
    ws['A1'], ws['A2'] = heading, sub
    ws['A1'].font = TF
    ws['A2'].font = Font(name='Arial', size=9, italic=True, color='595959')
    for k, h in enumerate(headers, 1):
        c = ws.cell(4, k, h)
        c.font, c.fill, c.border = HF, HFILL, BD
        c.alignment = Alignment(wrap_text=True, vertical='center', horizontal='center')
    for i, row in enumerate(rows):
        for k, v in enumerate(row, 1):
            c = ws.cell(5 + i, k, v)
            c.font, c.border = BF, BD
            c.alignment = Alignment(wrap_text=True, vertical='top')
            if k in numcols:
                c.number_format = NUM
            if fills and fills[i]:
                c.fill = fills[i]
    for k, wdt in enumerate(widths, 1):
        ws.column_dimensions[get_column_letter(k)].width = wdt
    ws.freeze_panes = 'A5'
    if rows:
        ws.auto_filter.ref = 'A4:%s%d' % (get_column_letter(len(headers)), 4 + len(rows))
    return ws


r4 = lambda v: round(v or 0, 4)
info = {}
for st in (B, F):
    for r in st['rows']:
        info[(r['bp'], r['cat'])] = r

summary = []
for bp in BPS:
    acc = [l for l in A['lots'] if l['bp'] == bp]
    bef = [l for l in B['lots'] if l['bp'] == bp]
    aft = [l for l in F['lots'] if l['bp'] == bp]

    # ---- theo mã
    agg = collections.defaultdict(lambda: dict(na=0, ta=0.0, nb=0, tb=0.0, na2=0, ta2=0.0, h=set(), notes=set()))
    for l in acc:
        if l['cat'] and l.get('expired'):
            agg[l['cat']]['notes'].add('lô hết hạn không nạp')
        elif l['cat']:
            g = agg[l['cat']]
            g['na'] += 1
            g['ta'] += l['amount'] if l['amount'] is not None else l['ton']
            g['h'].add(l['h'])
            if l['note']:
                g['notes'].add(l['note'])
    for l in bef:
        g = agg[l['cat']]
        g['nb'] += 1
        g['tb'] += l['on_hand']
    for l in aft:
        g = agg[l['cat']]
        g['na2'] += 1
        g['ta2'] += l['on_hand']
    rows, fills = [], []
    n_diff_before = n_diff_after = 0
    for cat in sorted(agg):
        g = agg[cat]
        if not (g['ta'] or g['tb'] or g['ta2']):
            continue
        i = info.get((bp, cat), {})
        d1, d2 = r4(g['tb'] - g['ta']), r4(g['ta2'] - g['ta'])
        n_diff_before += abs(d1) > EPS
        n_diff_after += abs(d2) > EPS
        kq = 'Khớp' if abs(d2) <= EPS else 'Lệch'
        rows.append([cat, i.get('name'), i.get('nsx'), i.get('unit'), i.get('h') or ', '.join(sorted(g['h'])), g['na'], r4(g['ta']),
                     g['nb'], r4(g['tb']), d1, g['na2'], r4(g['ta2']), d2, kq, '; '.join(sorted(g['notes']))])
        fills.append(RED if kq == 'Lệch' else (YEL if abs(d1) > EPS else None))
    sheet('%s - Theo mã' % bp, 'TỒN THEO MÃ DANH MỤC - %s' % NAMES[bp],
          'Access = CMS 3.0 lúc %s (đã quy đổi về ĐVT phòng). Web trước = DB %s lúc %s. Web sau = sau khi chạy file SQL (chạy thử trên bản sao). Vàng = web trước lệch Access, đỏ = sau khi chạy vẫn lệch.' % (A['at'], B['db'], B['at']),
          ['Mã DM', 'Tên hoá chất', 'NSX', 'ĐVT', 'Mã CMS 3.0', 'Số lô Access', 'Tồn Access', 'Số lô web trước', 'Tồn web trước', 'Chênh trước (web - Access)',
           'Số lô web sau', 'Tồn web sau', 'Chênh sau', 'Kết quả', 'Ghi chú'],
          rows, [9, 42, 13, 7, 15, 9, 12, 9, 12, 12, 9, 12, 10, 9, 32], numcols=(7, 9, 10, 12, 13), fills=fills)

    # ---- theo lô (khoá = mã XN)
    bmap = {l['maxn']: l for l in bef if l['maxn']}
    amap = {l['maxn']: l for l in aft if l['maxn']}
    lrows, lfills = [], []
    seen = set()
    for l in sorted(acc, key=lambda x: (x['cat'] or '', x['h'], x['maxn'])):
        b, f = bmap.get(l['maxn']), amap.get(l['maxn'])
        seen.add(l['maxn'])
        target = l['amount'] if l['amount'] is not None else l['ton']
        if l.get('expired'):
            kq = 'Hết hạn - không nạp' if not f else 'Lệch'
        elif not l['loaded']:
            kq = 'Không nạp được'
        elif f and abs(f['on_hand'] - target) <= EPS and (not b or b['code'] == f['code']):
            kq = 'Khớp'
        elif f and b and b['code'] != f['code']:
            kq = 'Đổi mã xuất nhập'
        else:
            kq = 'Lệch'
        btxt = ('Hết hạn (xoá)' if b else 'Hết hạn') if l.get('expired') else ('Lô mới' if not b else ('Đổi tồn' if abs(b['on_hand'] - target) > EPS else ''))
        lrows.append([l['maxn'], l['h'], l['ten'], l['solo'], l['hsd'], l['dvt_a'], l['ton'], l['cat'], l['unit'], l['amount'],
                      b['code'] if b else None, b['on_hand'] if b else None, btxt, f['code'] if f else None, f['on_hand'] if f else None, kq, l['note']])
        lfills.append(YEL if kq == 'Hết hạn - không nạp' else (RED if kq != 'Khớp' else (YEL if btxt else None)))
    for l in bef:   # lô web không còn trong Access (đã hết) hoặc web tự nhập
        if l['maxn'] in seen:
            continue
        gone = l['maxn'] and l['maxn'] not in amap
        lrows.append([l['maxn'] or '(web)', '', '', '', '', '', 0, l['cat'], l['unit'], 0, l['code'], l['on_hand'],
                      'Access đã hết' if l['maxn'] else 'Phiếu web', None, None, 'Khớp' if gone else 'Lệch',
                      'Access không còn tồn - phiếu web bị xoá hẳn khi chạy SQL' if l['maxn'] else 'Không phải tồn đầu CMS 3.0'])
        lfills.append(YEL if l['maxn'] else RED)
    sheet('%s - Theo lô' % bp, 'TỒN THEO LÔ (mã XN Access) - %s' % NAMES[bp], 'Mã xuất nhập web được giữ nguyên (nối bằng mã XN Access). Lô mới = Access có, web chưa có (thêm phiếu mới); Đổi tồn = Access đã xuất / cân đối từ lần trước (sửa số lượng); Access đã hết = phiếu web bị xoá hẳn.',
          ['Mã XN Access', 'Mã CMS 3.0', 'Tên (Access)', 'Số lô', 'Hạn sử dụng', 'ĐVT Access', 'Tồn Access', 'Mã DM', 'ĐVT phòng', 'Tồn cập nhật',
           'Mã xuất nhập web trước', 'Tồn web trước', 'Biến động', 'Mã xuất nhập web sau', 'Tồn web sau', 'Kết quả', 'Ghi chú'],
          lrows, [12, 10, 34, 13, 11, 8, 11, 9, 8, 11, 18, 11, 12, 18, 11, 12, 30], numcols=(7, 10, 12, 15), fills=lfills)

    sb = sum(l['on_hand'] for l in bef)
    sa = sum(l['on_hand'] for l in aft)
    st = sum((l['amount'] if l['amount'] is not None else 0) for l in acc)
    n_keep = sum(1 for r in lrows if r[10] and r[13] and r[10] == r[13])
    summary.append([NAMES[bp], len(acc), r4(sum(l['ton'] for l in acc)), sum(1 for l in acc if l.get('expired')),
                    sum(1 for l in acc if not l['loaded'] and not l.get('expired')), len(bef), r4(sb),
                    sum(1 for r in lrows if r[12] == 'Lô mới'), sum(1 for r in lrows if r[12] == 'Đổi tồn'), sum(1 for r in lrows if r[12] == 'Access đã hết'),
                    n_diff_before, len(aft), r4(sa), n_diff_after, n_keep])

ws = sheet('Tổng hợp', 'SO SÁNH TỒN HOÁ CHẤT WEB ↔ ACCESS (CMS 3.0) - %s' % A['plant'],
           'Access lúc %s. Web trước: DB %s lúc %s. Web sau: sau khi chạy file SQL cập nhật tồn đầu (đã chạy thử trên bản sao DB).' % (A['at'], B['db'], B['at']),
           ['Bộ phận', 'Số lô Access', 'Tổng tồn Access (ĐVT Access)', 'Lô hết hạn (không nạp)', 'Lô không nạp được', 'Số lô web trước', 'Tổng tồn web trước', 'Lô mới', 'Lô đổi tồn',
            'Lô Access đã hết (xoá)', 'Mã lệch trước', 'Số lô web sau', 'Tổng tồn web sau', 'Mã lệch sau', 'Lô giữ nguyên mã xuất nhập'],
           summary, [16, 11, 18, 11, 11, 11, 16, 9, 9, 10, 10, 11, 16, 10, 12], numcols=(3, 7, 13))
r = 6 + len(summary)
for t in ['Mỗi bộ phận 2 sheet: <BP> - Theo mã và <BP> - Theo lô.',
          'Tổng tồn Access và web có thể khác do quy đổi ĐVT (vd g → mg): xem cột Ghi chú.',
          'Lô hết hạn (quá hạn sử dụng, hoặc đã mở nắp mà quá hạn dùng nội bộ, tính theo ngày chạy) KHÔNG nạp lên web - tồn web = tồn Access trừ các lô này.',
          'Dòng DM phòng được thêm (có tồn, chưa khai): %s' % (', '.join('%s %s' % (x[0], x[1]) for x in A['new_rows']) or 'không có')]:
    ws.cell(r, 1, t).font = BF
    r += 1
exp = [l for l in A['lots'] if l.get('expired')]
if exp:
    sheet('Hết hạn', 'LÔ ACCESS CÒN TỒN NHƯNG ĐÃ HẾT HẠN - KHÔNG NẠP', 'Quá hạn sử dụng, hoặc đã mở nắp mà quá hạn dùng nội bộ (tính theo ngày chạy).',
          ['Bộ phận', 'Mã XN', 'Mã CMS 3.0', 'Mã DM', 'Tên (Access)', 'Số lô', 'Hạn sử dụng', 'ĐVT Access', 'Tồn', 'Lý do'],
          [[l['bp'], l['maxn'], l['h'], l['cat'], l['ten'], l['solo'], l['hsd'], l['dvt_a'], l['ton'], l['note']] for l in exp],
          [10, 12, 10, 9, 40, 13, 11, 9, 11, 40], numcols=(9,))
bad = [l for l in A['lots'] if not l['loaded'] and not l.get('expired')]
if bad:
    sheet('Không nạp được', 'LÔ ACCESS CÒN TỒN NHƯNG KHÔNG NẠP ĐƯỢC', 'Cần thêm mã danh mục / ĐVT rồi chạy lại skill.',
          ['Bộ phận', 'Mã XN', 'Mã CMS 3.0', 'Tên (Access)', 'ĐVT Access', 'Tồn', 'Lý do'],
          [[l['bp'], l['maxn'], l['h'], l['ten'], l['dvt_a'], l['ton'], l['note']] for l in bad], [10, 12, 10, 40, 9, 11, 70], numcols=(6,))
wb.save(OUT)
for s in summary:
    print(s)
