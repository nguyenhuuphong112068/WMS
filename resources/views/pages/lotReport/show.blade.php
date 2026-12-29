{{--
| PHIẾU THEO DÕI SỬ DỤNG CỦA MỘT MÃ XUẤT NHẬP / MÃ ỐNG CHUẨN (LotReportController::show)
| Trang in độc lập A4 ngang, mở ở tab mới khi bấm vào mã ở bất kỳ trang nào (layout.lotLink).
| Dùng chung cho chất chuẩn, hoá chất, vật tư, VPP; phần khác nhau do controller đưa vào:
|   $info    : 2 khung thông tin (mặt hàng | lô nhập), mỗi loại hàng một bộ dòng riêng
|   $columns : cột của bảng theo dõi [khoá, Việt, Anh, bề rộng mm, kiểu], $rows đã có sẵn in / out / balance
| Tiêu đề bảng lặp lại mỗi trang; mã + số trang in ở lề dưới mọi trang (@page margin box).
--}}
@php
    $naClass = fn ($value) => $value === 'NA' ? 'na' : '';
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $form['title'] }} - {{ $import->code }}</title>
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

            @bottom-left {
                content: "{{ $import->code }}";
                font-family: Arial, sans-serif;
                font-size: 8pt;
                color: #5A6778;
            }

            @bottom-right {
                content: "Trang/ Page " counter(page) " / " counter(pages);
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
            font-size: 8.5pt;
            line-height: 1.35;
            color: var(--ink);
            background: var(--bg-neutral);
        }

        /* ---------- Thanh công cụ (chỉ trên màn hình) ---------- */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(46, 123, 196, .12);
            color: var(--text-main);
        }

        .toolbar .tb-title {
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--primary);
            text-transform: uppercase;
            font-size: 14px;
        }

        .toolbar .tb-code {
            font-family: Consolas, monospace;
            background: var(--primary-soft);
            color: var(--primary-dark);
            padding: 3px 10px;
            border-radius: 8px;
            font-size: 13px;
        }

        .toolbar .tb-space {
            flex: 1;
        }

        .toolbar button {
            border: 0;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
        }

        .toolbar .btn-print {
            background: var(--primary);
            color: #fff;
        }

        .toolbar .btn-print:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .toolbar .btn-close {
            background: #EDF2F7;
            color: var(--text-main);
        }

        .toolbar .btn-close:hover {
            background: #E2E8F0;
        }

        /* ---------- Trang giấy ---------- */
        .paper {
            width: 279mm;
            margin: 20px auto 30px;
            padding: 9mm;
            background: #fff;
            border-radius: 4px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .1);
        }

        /* Nhãn song ngữ: tiếng Việt đậm, tiếng Anh nhỏ nghiêng */
        .en {
            font-weight: 400;
            font-style: italic;
            color: var(--ink-soft);
        }

        .na {
            color: var(--ink-soft);
        }

        /* ---------- Đầu phiếu ---------- */
        .doc-head {
            display: grid;
            grid-template-columns: 58mm 1fr 58mm;
            border: .35mm solid var(--line);
        }

        .doc-head > div {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2.5mm 4mm;
        }

        .doc-head > div + div {
            border-left: .25mm solid var(--line);
        }

        .doc-head .brand {
            flex-direction: row;
            align-items: center;
            gap: 2.5mm;
        }

        .brand img {
            width: 9.5mm;
            height: auto;
            display: block;
        }

        .brand span {
            font-family: "Arimo", Arial, sans-serif;
            font-weight: 700;
            font-size: 16pt;
            letter-spacing: .6mm;
            color: var(--brand-teal);
        }

        .doc-title {
            text-align: center;
        }

        .doc-title h1 {
            margin: 0;
            font-size: 15pt;
            line-height: 1.25;
        }

        .doc-title .en {
            font-size: 9.5pt;
        }

        .doc-code .lot {
            font-size: 11.5pt;
            font-weight: 700;
            white-space: nowrap;
        }

        /* ---------- Tên mặt hàng ---------- */
        .item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6mm;
            padding: 2.2mm 4mm;
            background: var(--primary-soft);
            border: .35mm solid var(--line);
            border-top: 0;
        }

        .item .name {
            font-size: 13pt;
            font-weight: 700;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .item .pictos {
            display: flex;
            flex-shrink: 0;
            gap: 1.5mm;
        }

        /* ---------- Thông tin mặt hàng | lô nhập | tồn ---------- */
        .info {
            display: grid;
            grid-template-columns: 1fr 1fr 38mm;
            border: .35mm solid var(--line);
            border-top: 0;
            margin-bottom: 4mm;
        }

        .info > section + section {
            border-left: .25mm solid var(--line);
        }

        .info > section {
            padding: 2mm 4mm;
        }

        .info h2 {
            margin: 0 0 1mm;
            font-size: 9pt;
            color: var(--primary-dark);
        }

        .info dl {
            display: grid;
            grid-template-columns: 54mm 1fr;
            margin: 0;
        }

        .info dt,
        .info dd {
            margin: 0;
            padding: .7mm 0;
            border-top: .2mm solid var(--line-soft);
        }

        .info dt {
            padding-right: 2mm;
            font-weight: 700;
        }

        .info dt .en {
            font-size: 7.5pt;
        }

        .info dd {
            overflow-wrap: anywhere;
        }

        .info > .stock {
            display: flex;
            flex-direction: column;
            padding: 0;
        }

        .stock div {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 1.5mm 4mm;
            font-weight: 700;
        }

        .stock div + div {
            border-top: .25mm solid var(--line);
        }

        .stock .en {
            font-size: 7pt;
        }

        .stock .fig {
            margin-top: .5mm;
            font-size: 12pt;
            font-variant-numeric: tabular-nums;
        }

        .stock .now {
            background: var(--primary-soft);
        }

        .stock .now .fig {
            font-size: 15pt;
            color: var(--primary-dark);
        }

        /* ---------- Bảng theo dõi ---------- */
        table.log {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        table.log thead {
            display: table-header-group;
        }

        table.log tr {
            page-break-inside: avoid;
        }

        table.log th,
        table.log td {
            border: .25mm solid var(--line);
            padding: 1.3mm 1.6mm;
            overflow-wrap: anywhere;
        }

        table.log th {
            background: var(--primary-soft);
            text-align: center;
            vertical-align: middle;
            line-height: 1.2;
        }

        table.log th .en {
            display: block;
            margin-top: .4mm;
            font-size: 7pt;
        }

        table.log td {
            vertical-align: top;
        }

        table.log .center {
            text-align: center;
        }

        table.log td.act {
            text-align: center;
            font-weight: 700;
        }

        table.log td.num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        table.log td.balance {
            font-weight: 700;
        }

        table.log td.purpose {
            white-space: pre-line;
        }

        table.log tr.total td {
            border-top-width: .5mm;
            background: var(--primary-soft);
            font-weight: 700;
        }

        table.log tr.total .label {
            text-align: right;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 4mm;
        }

        .footer strong {
            margin-left: 2mm;
        }

        @media print {
            body {
                background: #fff;
            }

            .toolbar {
                display: none;
            }

            .paper {
                width: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <i class="fas fa-clipboard-list" style="color: var(--primary)"></i>
        <span class="tb-title">Phiếu theo dõi sử dụng</span>
        <span class="tb-code">{{ $import->code }}</span>
        <span class="tb-space"></span>
        <button type="button" class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> In phiếu</button>
        <button type="button" class="btn-close" onclick="window.close()"><i class="fas fa-times"></i> Đóng</button>
    </div>

    <div class="paper">
        <header class="doc-head">
            <div class="brand">
                <img src="{{ asset('img/iconstella.svg') }}" alt="Stella">
                <span>STELLA</span>
            </div>
            <div class="doc-title">
                <h1>{{ $form['title'] }}</h1>
                <div class="en">{{ $form['title_en'] }}</div>
            </div>
            <div class="doc-code">
                <div><b>{{ $codeLabel[0] }}</b> <span class="en">/ {{ $codeLabel[1] }}</span></div>
                <div class="lot">{{ $import->code }}</div>
            </div>
        </header>

        <div class="item">
            <div class="name">{{ $import->item_name ?: 'NA' }}</div>
            @if ($pictograms)
                <div class="pictos">
                    @foreach ($pictograms as $picto)
                        @include('pages.shared.safetyPictogram', ['code' => $picto, 'size' => 34])
                    @endforeach
                </div>
            @endif
        </div>

        <div class="info">
            @foreach ($info as [$groupVi, $groupEn, $lines])
                <section>
                    <h2>{{ $groupVi }} <span class="en">/ {{ $groupEn }}</span></h2>
                    <dl>
                        @foreach ($lines as [$vi, $en, $value])
                            @php $value = trim((string) $value) !== '' ? $value : 'NA'; @endphp
                            <dt>{{ $vi }} <span class="en">/ {{ $en }}</span></dt>
                            <dd class="{{ $naClass($value) }}">{{ $value }}</dd>
                        @endforeach
                    </dl>
                </section>
            @endforeach
            <section class="stock">
                <div>Tổng lượng nhập<span class="en">Total imported</span>
                    <span class="fig">{{ $totals['in'] }} {{ $unit }}</span></div>
                <div>Tổng lượng xuất<span class="en">Total exported</span>
                    <span class="fig">{{ $totals['out'] }} {{ $unit }}</span></div>
                <div class="now">Tồn hiện tại<span class="en">Current balance</span>
                    <span class="fig">{{ $totals['stock'] }} {{ $unit }}</span></div>
            </section>
        </div>

        <table class="log">
            <colgroup>
                <col style="width: 10mm">
                @foreach ($columns as [, , , $width])
                    <col @if ($width) style="width: {{ $width }}mm" @endif>
                @endforeach
            </colgroup>
            <thead>
                <tr>
                    <th>STT<span class="en">No.</span></th>
                    @foreach ($columns as [, $vi, $en, , $type])
                        <th>{{ $vi }}{{ $type === 'num' && $unit !== '' ? ' (' . $unit . ')' : '' }}<span
                                class="en">{{ $en }}</span></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $index => $row)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        @foreach ($columns as [$key, , , , $type])
                            @php $value = $row[$key] ?? 'NA'; @endphp
                            <td class="{{ $type }} {{ $key }} {{ $naClass($value) }}">{{ $value }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="3" class="label">Cộng <span class="en">/ Total</span></td>
                    <td class="num">{{ $totals['in'] }}</td>
                    <td class="num">{{ $totals['out'] }}</td>
                    <td class="num">{{ $totals['stock'] }}</td>
                    <td colspan="{{ count($columns) - 5 }}"></td>
                </tr>
            </tbody>
        </table>

        <footer class="footer">
            <div>Người in <span class="en">/ Printed by</span>:<strong>{{ $printedBy }}</strong></div>
            <div>Ngày in <span class="en">/ Printed date</span>:<strong>{{ $printedAt }}</strong></div>
        </footer>
    </div>
</body>

</html>
