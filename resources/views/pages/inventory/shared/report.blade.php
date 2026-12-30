{{--
| BÁO CÁO NHẬP XUẤT TỒN vật tư / hoá chất / chất chuẩn / VPP của một kho trong kỳ
| (Concerns\ImportExportStockReport::report). Trang in độc lập A4 ngang, mở ở tab mới từ nút
| "Báo cáo nhập xuất tồn" trên thanh Kỳ Báo Cáo của 4 màn hình Tồn.
| Thân báo cáo là một bảng theo mặt hàng, cột Mã xuất nhập liệt kê từng mã kèm mã định khu
| hiện tại (mã hết hàng cuối kỳ in mờ).
--}}
@php
    $num = fn($value) => rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.');
    $date = fn($value) => \Carbon\Carbon::parse($value)->format('d/m/Y');

    // Chuyển phòng ban chỉ tách riêng ở chất chuẩn và hiếm khi có: kỳ nào không phát sinh thì bỏ cột
    $kinds = array_values(array_filter(
        ['imported', 'balanced', 'used', 'transferred', 'cancelled'],
        fn($kind) => $kind !== 'transferred' || collect($items)->contains(fn($item) => $item['transferred'] != 0),
    ));
    $warehouseName = $warehouse === '' ? 'Tất cả kho' : $warehouses[$warehouse];
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ $departmentName }} - {{ $date($period['from']) }} - {{ $date($period['to']) }}</title>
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

        .toolbar label {
            display: flex;
            flex-direction: column;
            gap: 3px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .4px;
            text-transform: uppercase;
            color: var(--ink-soft);
        }

        .toolbar input,
        .toolbar select {
            height: 34px;
            max-width: 260px;
            padding: 4px 10px;
            border: 1px solid var(--primary-lighter);
            border-radius: 8px;
            background: #fff;
            font: 600 13px Arial, sans-serif;
            color: var(--text-main);
        }

        .toolbar input:focus,
        .toolbar select:focus {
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

        .doc-head .when {
            margin-top: 1mm;
            font-size: 10.5pt;
            text-align: center;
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

        .none {
            margin-top: 5mm;
            padding: 6mm;
            border: .25mm dashed var(--line);
            border-radius: 2mm;
            text-align: center;
            color: var(--ink-soft);
        }

        /* ---------- Bảng nhập xuất tồn ---------- */
        table {
            width: 100%;
            margin-top: 5mm;
            border-collapse: collapse;
            counter-reset: row;
            font-size: 8.5pt;
            line-height: 1.3;
        }

        th,
        td {
            padding: .8mm 1.3mm;
            border: .2mm solid var(--line-soft);
            vertical-align: middle;
        }

        th {
            background: var(--primary-soft);
            color: var(--primary-dark);
            font-size: 8pt;
        }

        tbody tr {
            counter-increment: row;
            break-inside: avoid;
        }

        td.stt::before {
            content: counter(row);
        }

        td.stt,
        td.mid {
            text-align: center;
            white-space: nowrap;
        }

        td.num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        td.num.zero {
            color: #A0AEC0;
        }

        td.is-stock {
            font-weight: 700;
        }

        td .sub {
            font-size: 8pt;
            color: var(--ink-soft);
        }

        /* Mỗi mã một hàng, định khu đứng cạnh mã */
        .codes {
            display: grid;
            grid-template-columns: 28mm auto;
            justify-content: start;
            gap: .5mm 2mm;
            text-align: left;
        }

        td .codes {
            font-size: 8pt;
            line-height: 1.25;
            white-space: nowrap;
        }

        .in-stock {
            margin-top: 4mm;
            font-size: 10pt;
        }

        .in-stock b {
            font-size: 12pt;
            color: var(--primary-dark);
        }

        .in-stock + table {
            margin-top: 2mm;
        }

        td .name {
            font-weight: 700;
        }

        td a {
            color: var(--primary-dark);
            text-decoration: none;
        }

        td a:hover {
            text-decoration: underline;
        }

        td .is-out {
            color: #8794A5;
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
    {{-- Đổi bất kỳ ô nào là tính lại cả báo cáo --}}
    <form class="toolbar" id="rpForm" method="GET" action="{{ url()->current() }}">
        <label>Khoảng thời gian
            <select id="rpPreset">
                <option value="">Tự chọn</option>
                @foreach ($presets as $preset)
                    @php [$pf, $pt] = [$preset['from']->format('Y-m-d'), $preset['to']->format('Y-m-d')]; @endphp
                    <option value="{{ $pf }}|{{ $pt }}" @selected($pf === $period['from'] && $pt === $period['to'])>{{ $preset['label'] }}</option>
                @endforeach
            </select>
        </label>
        <label>Từ ngày <input type="date" name="from_date" value="{{ $period['from'] }}"></label>
        <label>Đến ngày <input type="date" name="to_date" value="{{ $period['to'] }}"></label>
        <label title="Lọc theo vị trí hiện tại của lô hàng">Kho
            <select name="warehouse" class="rp-auto">
                <option value="">Tất cả kho</option>
                @foreach ($warehouses as $id => $name)
                    <option value="{{ $id }}" @selected((string) $id === $warehouse)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        @if ($module === 'chemical')
            <label>Hoá chất VS
                <select name="vs" class="rp-auto">
                    <option value="all" @selected($vs === 'all')>Tất cả</option>
                    <option value="yes" @selected($vs === 'yes')>Hoá chất VS</option>
                    <option value="no" @selected($vs === 'no')>Không phải VS</option>
                </select>
            </label>
        @endif
        <button type="submit" class="btn-main"><i class="fas fa-search"></i> Xem</button>
        <span class="space"></span>
        <button type="button" class="btn-main" onclick="window.print()"><i class="fas fa-print"></i> In / Lưu PDF</button>
        <button type="button" class="btn-plain" onclick="window.close()"><i class="fas fa-times"></i> Đóng</button>
    </form>

    <div class="paper">
        <header class="doc-head">
            <div class="brand"><img src="{{ asset('img/iconstella.svg') }}" alt=""> STELLA</div>
            <div>
                <h1>{{ $title }}</h1>
                <div class="when">Từ <b>{{ $date($period['from']) }}</b> đến <b>{{ $date($period['to']) }}</b></div>
            </div>
            <dl class="doc-meta">
                <dt>Bộ phận</dt>
                <dd>{{ $departmentName }}</dd>
                <dt>Kho</dt>
                <dd>{{ $warehouseName }}</dd>
                @if ($vs !== 'all')
                    <dt>Lọc</dt>
                    <dd>{{ $vs === 'yes' ? 'Hoá chất VS' : 'Không phải VS' }}</dd>
                @endif
            </dl>
        </header>

        @if (!$items)
            <div class="none">Kho không có tồn và không có phát sinh nào trong khoảng thời gian này.</div>
        @else
            <div class="in-stock">Tổng số {{ $noun }} còn tồn cuối kỳ: <b>{{ $num($inStockCount) }}</b>
                (đếm theo {{ $countBy === 'name' ? 'tên' : 'mã' }} {{ $noun }})</div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 9mm">STT</th>
                        <th>Tên {{ $noun }}</th>
                        <th style="width: 66mm" title="Vị trí hiện tại của từng mã. Mã in mờ là mã đã hết hàng cuối kỳ">
                            <div class="codes"><span>{{ $labels['codes'] }}</span><span>Định khu hiện tại</span></div>
                        </th>
                        <th style="width: 11mm">Đơn vị</th>
                        <th style="width: 17mm">Tồn đầu kỳ</th>
                        @foreach ($kinds as $kind)
                            <th style="width: 15mm">{{ $labels[$kind] }}</th>
                        @endforeach
                        <th style="width: 17mm">Tồn cuối kỳ</th>
                        <th style="width: 19mm" title="Hạn dùng gần nhất trong các mã còn tồn">Hạn dùng</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td class="stt"></td>
                            <td>
                                <div class="name">{{ $item['name'] }}</div>
                                <div class="sub">{{ implode(' · ', array_filter([$item['code'], $item['sub']])) }}</div>
                            </td>
                            <td>
                                <div class="codes">
                                    @foreach ($item['lots'] as $lot)
                                        <a href="{{ route('lotReport', ['code' => $lot['code']]) }}" target="_blank"
                                            @class(['is-out' => !$lot['in_stock']]) title="Mở phiếu theo dõi sử dụng{{ $lot['in_stock'] ? '' : ' (đã hết hàng cuối kỳ)' }}">{{ $lot['code'] }}</a>
                                        <span @class(['sub' => !$lot['location'], 'is-out' => !$lot['in_stock']]) title="{{ $lot['location_title'] }}">{{ $lot['location'] ?? ($lot['in_stock'] ? 'Chưa xếp vị trí' : '') }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="mid">{{ $item['unit'] }}</td>
                            <td class="num is-stock {{ $item['opening'] == 0 ? 'zero' : '' }}">{{ $num($item['opening']) }}</td>
                            @foreach ($kinds as $kind)
                                <td class="num {{ $item[$kind] == 0 ? 'zero' : '' }}">{{ $num($item[$kind]) }}</td>
                            @endforeach
                            <td class="num is-stock {{ $item['closing'] == 0 ? 'zero' : '' }}">{{ $num($item['closing']) }}</td>
                            <td class="mid">{{ $item['nearest_expiry'] ? $date($item['nearest_expiry']) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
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

            // Đổi kho / hoá chất VS / mốc nhanh là xem lại luôn
            document.querySelectorAll('.rp-auto').forEach(function(field) {
                field.addEventListener('change', function() { form.submit(); });
            });
            document.getElementById('rpPreset').addEventListener('change', function() {
                if (!this.value) return;
                var range = this.value.split('|');
                form.elements.from_date.value = range[0];
                form.elements.to_date.value = range[1];
                form.submit();
            });
        })();
    </script>
</body>

</html>
