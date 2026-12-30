{{--
| DANH MỤC CỦA PHÒNG - trang in A4 ngang dùng chung cho Vật Tư / Hoá Chất / Chất Chuẩn / VPP
| (Concerns\DepartmentCategoryReport::report), mở ở tab mới từ nút "Xem / In danh mục". Cùng khuôn với
| Báo cáo nhập xuất tồn (inventory/shared/report). Cột do controller khai, cột trống cả danh sách đã bỏ.
--}}
@php
    $num = fn($value) => number_format($value);
    $title = "Danh mục {$noun} của phòng";
    $classCount = array_sum(array_map('count', $filters['class']));
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ $departmentName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/iconstella.svg') }}">
    <link rel="stylesheet" href="{{ asset('dataTable/plugins/fontawesome-free/css/all.min.css') }}">
    <style>
        @font-face {
            font-family: "Arimo";
            src: url("{{ asset('fonts/Arimo/Arimo-Bold.ttf') }}") format("truetype");
            font-weight: 700;
        }

        :root {
            --primary: #2E7BC4;
            --primary-dark: #1F5E9E;
            --primary-lighter: #9CC7EE;
            --primary-soft: #EAF3FC;
            --bg-neutral: #F5F9FD;
            --text-main: #2D3748;
            --brand-teal: #1C6E86;
            --ink: #1A202C;
            --ink-soft: #5A6778;
            --line: #A9B7C6;
            --line-soft: #DCE4EC;
        }

        @page {
            size: A4 landscape;
            margin: 9mm 9mm 13mm;

            @bottom-right {
                content: "Trang " counter(page) " / " counter(pages);
                font-family: Arial, sans-serif;
                font-size: 8pt;
                color: #5A6778;
            }
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, "Helvetica Neue", sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: var(--ink);
            background: var(--bg-neutral);
        }

        /* ---------- Thanh công cụ (chỉ trên màn hình) ---------- */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 5;
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 8px 12px;
            padding: 10px 20px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(46, 123, 196, .12);
            color: var(--text-main);
        }

        .toolbar .field {
            display: flex;
            flex-direction: column;
            gap: 3px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .4px;
            text-transform: uppercase;
            color: var(--ink-soft);
        }

        .toolbar input[type="search"],
        .toolbar select,
        .toolbar summary {
            height: 34px;
            max-width: 260px;
            padding: 4px 10px;
            border: 1px solid var(--primary-lighter);
            border-radius: 8px;
            background: #fff;
            font: 600 13px Arial, sans-serif;
            letter-spacing: 0;
            text-transform: none;
            color: var(--text-main);
        }

        .toolbar input[type="search"]:focus,
        .toolbar select:focus,
        .toolbar summary:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(46, 123, 196, .14);
        }

        .toolbar button {
            height: 34px;
            border: 0;
            border-radius: 8px;
            padding: 0 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
        }

        .btn-main {
            background: var(--primary);
            color: #fff;
        }

        .btn-main:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn-plain {
            background: #EDF2F7;
            color: var(--text-main);
        }

        .btn-plain:hover {
            background: #E2E8F0;
        }

        .toolbar .space {
            flex: 1;
        }

        /* Ô chọn nhiều: bấm mở khung ô tick */
        .pick {
            position: relative;
        }

        .pick summary {
            min-width: 130px;
            line-height: 24px;
            white-space: nowrap;
            cursor: pointer;
        }

        .pick .panel {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            display: grid;
            gap: 12px 22px;
            width: max-content;
            max-width: 88vw;
            max-height: 70vh;
            padding: 14px 16px;
            overflow: auto;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 10px 30px rgba(31, 94, 158, .22);
            font: 400 13px Arial, sans-serif;
            letter-spacing: 0;
            text-transform: none;
            color: var(--text-main);
        }

        .pick .panel.is-class {
            grid-template-columns: repeat(3, minmax(190px, 270px));
        }

        .pick .panel b {
            display: block;
            margin-bottom: 4px;
            color: var(--primary-dark);
        }

        .pick .panel label {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            padding: 3px 0;
            cursor: pointer;
        }

        /* ---------- Trang giấy: bề rộng cố định để bản in giống bản đang xem ---------- */
        .paper {
            width: 279mm;
            margin: 20px auto 30px;
            padding: 9mm;
            background: #fff;
            border-radius: 4px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .1);
        }

        .doc-head {
            display: grid;
            grid-template-columns: 52mm 1fr 68mm;
            align-items: center;
            gap: 4mm;
            padding-bottom: 4mm;
            border-bottom: .5mm solid var(--primary);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 2.5mm;
            font: 700 16pt "Arimo", Arial, sans-serif;
            letter-spacing: .6mm;
            color: var(--brand-teal);
        }

        .brand img {
            width: 9.5mm;
        }

        .doc-head h1 {
            margin: 0;
            font-size: 16pt;
            line-height: 1.25;
            text-align: center;
            text-transform: uppercase;
        }

        .doc-meta {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: .8mm 3mm;
            margin: 0;
            font-size: 8.5pt;
        }

        .doc-meta dt {
            color: var(--ink-soft);
        }

        .doc-meta dd {
            margin: 0;
            font-weight: 700;
        }

        .conditions {
            display: flex;
            flex-wrap: wrap;
            gap: .5mm 6mm;
            margin-top: 3mm;
        }

        .conditions span {
            color: var(--ink-soft);
        }

        .total {
            margin-top: 3mm;
            font-size: 10pt;
        }

        .total b {
            font-size: 12pt;
            color: var(--primary-dark);
        }

        .total span {
            font-size: 9pt;
            color: var(--ink-soft);
        }

        .none {
            margin-top: 5mm;
            padding: 6mm;
            border: .25mm dashed var(--line);
            border-radius: 2mm;
            text-align: center;
            color: var(--ink-soft);
        }

        /* ---------- Bảng danh mục ---------- */
        table {
            width: 100%;
            margin-top: 2mm;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8.5pt;
            line-height: 1.3;
        }

        th,
        td {
            padding: .8mm 1.3mm;
            border: .2mm solid var(--line-soft);
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        th {
            background: var(--primary-soft);
            color: var(--primary-dark);
            font-size: 8pt;
            overflow-wrap: normal;
        }

        tbody tr {
            break-inside: avoid;
        }

        tr.group td {
            padding: 1.2mm 1.3mm;
            background: #F3F7FB;
            font-size: 9.5pt;
            font-weight: 700;
            color: var(--primary-dark);
            break-after: avoid;
        }

        tr.group span {
            font-weight: 400;
            color: var(--ink-soft);
        }

        td.mid {
            text-align: center;
        }

        td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        td .sub {
            font-size: 8pt;
            color: var(--ink-soft);
        }

        td .locked {
            font-size: 8pt;
            color: #DC2626;
        }

        .foot {
            display: flex;
            justify-content: space-between;
            margin-top: 5mm;
            color: var(--ink-soft);
        }

        @media print {
            body {
                background: #fff;
            }

            .toolbar {
                display: none !important;
            }

            .paper {
                width: 261mm;
                margin: 0 auto;
                padding: 0;
                box-shadow: none;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    <form class="toolbar" id="rpForm" method="GET" action="{{ url()->current() }}">
        <label class="field">Chia nhóm theo
            <select name="group" class="rp-auto">
                <option value="">Không chia nhóm</option>
                @foreach ($criteria as $key => $item)
                    <option value="{{ $key }}" @selected($key === $group)>{{ $item['label'] }}</option>
                @endforeach
            </select>
        </label>
        <div class="field">Phân loại
            <details class="pick">
                <summary>{{ $classCount ? "Đã chọn {$classCount}" : 'Tất cả' }}</summary>
                <div class="panel is-class">
                    @foreach ($criteria as $key => $item)
                        <div>
                            <b>{{ $item['label'] }}</b>
                            @foreach ($item['options'] as $value => $name)
                                <label><input type="checkbox" name="class[]" value="{{ $key }}:{{ $value }}"
                                        @checked(in_array((string) $value, array_map('strval', $filters['class'][$key] ?? []), true))> {{ $name }}</label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </details>
        </div>
        @if ($makers)
            <div class="field">Nhà sản xuất
                <details class="pick">
                    <summary>{{ $filters['maker'] ? 'Đã chọn ' . count($filters['maker']) : 'Tất cả' }}</summary>
                    <div class="panel">
                        <div>
                            @foreach ($makers as $name)
                                <label><input type="checkbox" name="maker[]" value="{{ $name }}" @checked(in_array($name, $filters['maker'], true))> {{ $name }}</label>
                            @endforeach
                        </div>
                    </div>
                </details>
            </div>
        @endif
        <label class="field">Định khu
            <select name="zone" class="rp-auto">
                <option value="">Tất cả</option>
                <option value="yes" @selected($filters['zone'] === 'yes')>Đã định khu</option>
                <option value="no" @selected($filters['zone'] === 'no')>Chưa định khu</option>
            </select>
        </label>
        <label class="field">Ngưỡng tồn
            <select name="stock" class="rp-auto">
                <option value="">Tất cả</option>
                <option value="yes" @selected($filters['stock'] === 'yes')>Đã khai đủ</option>
                <option value="no" @selected($filters['stock'] === 'no')>Chưa khai</option>
            </select>
        </label>
        <label class="field">Sử dụng
            <select name="status" class="rp-auto">
                <option value="">Tất cả</option>
                <option value="1" @selected($filters['status'] === '1')>Đang dùng</option>
                <option value="0" @selected($filters['status'] === '0')>Đã khoá</option>
            </select>
        </label>
        <label class="field">Tìm kiếm <input type="search" name="q" value="{{ $filters['q'] }}"></label>
        <button type="submit" class="btn-main"><i class="fas fa-search"></i> Xem</button>
        <span class="space"></span>
        <button type="button" class="btn-main" onclick="window.print()"><i class="fas fa-print"></i> In / Lưu PDF</button>
        <button type="button" class="btn-plain" onclick="window.close()"><i class="fas fa-times"></i> Đóng</button>
    </form>

    <div class="paper">
        <header class="doc-head">
            <div class="brand"><img src="{{ asset('img/iconstella.svg') }}" alt=""> STELLA</div>
            <h1>{{ $title }}</h1>
            <dl class="doc-meta">
                <dt>Bộ phận</dt>
                <dd>{{ $departmentName }}</dd>
                @if ($group !== '')
                    <dt>Chia nhóm</dt>
                    <dd>{{ $criteria[$group]['label'] }}</dd>
                @endif
            </dl>
        </header>

        @if ($conditions)
            <div class="conditions">
                @foreach ($conditions as $label => $text)
                    <div><span>{{ $label }}:</span> <b>{{ $text }}</b></div>
                @endforeach
            </div>
        @endif

        @if (!$total)
            <div class="none">Không có {{ $noun }} nào khớp với điều kiện đang chọn.</div>
        @else
            <div class="total">Tổng số {{ $noun }}: <b>{{ $num($total) }}</b>
                @if ($repeated)
                    <span>({{ $noun }} thuộc nhiều nhóm được liệt kê ở từng nhóm)</span>
                @endif
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 10mm">STT</th>
                        <th style="width: 16mm">Mã {{ $noun }}</th>
                        <th>Tên {{ $noun }}</th>
                        @foreach ($columns as $column)
                            <th style="width: {{ $column['width'] }}mm">{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                @foreach ($groups as $item)
                    <tbody>
                        @if ($item['name'] !== null)
                            <tr class="group">
                                <td colspan="{{ count($columns) + 3 }}">{{ $criteria[$group]['label'] }}: {{ $item['name'] }} <span>({{ $num($item['rows']->count()) }} {{ $noun }})</span></td>
                            </tr>
                        @endif
                        @foreach ($item['rows'] as $row)
                            <tr>
                                <td class="mid">{{ $loop->iteration }}</td>
                                <td class="mid">{{ $row['code'] }}</td>
                                <td>
                                    <b>{{ $row['name'] }}</b>
                                    @if (!$row['active'])
                                        <span class="locked">(Đã khoá)</span>
                                    @endif
                                    @if ($row['sub'])
                                        <div class="sub">{{ $row['sub'] }}</div>
                                    @endif
                                    @if ($row['note'])
                                        <div class="sub">Ghi chú: {{ $row['note'] }}</div>
                                    @endif
                                </td>
                                @foreach ($columns as $key => $column)
                                    <td class="{{ $column['class'] ?? '' }}">
                                        @foreach ((array) $row['cells'][$key] as $line)
                                            <div>{{ $line }}</div>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        @endif

        <footer class="foot">
            <div>Người lập: <b>{{ $printedBy }}</b></div>
            <div>Thời điểm lập: <b>{{ $printedAt }}</b></div>
        </footer>
    </div>

    <script>
        (function() {
            var form = document.getElementById('rpForm');
            var picks = document.querySelectorAll('.pick');

            document.querySelectorAll('.rp-auto').forEach(function(field) {
                field.addEventListener('change', function() { form.submit(); });
            });

            // Tick xong bấm ra ngoài khung là xem lại luôn nếu có thay đổi
            picks.forEach(function(pick) {
                var changed = false;
                pick.addEventListener('change', function() { changed = true; });
                pick.addEventListener('toggle', function() { if (!pick.open && changed) form.submit(); });
            });
            document.addEventListener('click', function(event) {
                picks.forEach(function(pick) {
                    if (pick.open && !pick.contains(event.target)) pick.open = false;
                });
            });
        })();
    </script>
</body>

</html>
