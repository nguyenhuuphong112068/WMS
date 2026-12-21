{{--
| PHIẾU THEO DÕI SỬ DỤNG CỦA MỘT MÃ XUẤT NHẬP / MÃ ỐNG CHUẨN (LotReportController::show)
| Trang in độc lập A4 ngang, mở ở tab mới khi bấm vào mã ở bất kỳ trang nào (layout.lotLink).
| Đầu phiếu (logo + SOP / biểu mẫu + tiêu đề) chỉ in ở trang 1; tiêu đề bảng lặp lại mỗi trang,
| số trang in ở lề dưới phải (@page margin box).
--}}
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
            --row-alt: #F2F2F2;
        }

        @page {
            size: A4 landscape;
            margin: 9mm 9mm 12mm;

            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-family: Arial, sans-serif;
                font-size: 8.5pt;
            }
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, "Helvetica Neue", sans-serif;
            color: #000;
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
            padding: 9mm 9mm 10mm;
            background: #fff;
            border-radius: 4px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .1);
        }

        .doc-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 2.5mm;
            padding-top: 2mm;
        }

        .brand img {
            width: 10mm;
            height: auto;
            display: block;
        }

        .brand span {
            font-family: "Arimo", Arial, sans-serif;
            font-weight: 700;
            font-size: 17pt;
            letter-spacing: .6mm;
            color: var(--brand-teal);
        }

        .doc-ref {
            text-align: right;
            font-size: 9pt;
            line-height: 1.7;
        }

        .doc-title {
            text-align: center;
            font-weight: 700;
            font-size: 16pt;
            line-height: 1.25;
            margin: 2mm 0 5mm;
        }

        /* ---------- Thông tin lô ---------- */
        .info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            column-gap: 8mm;
            margin-bottom: 2.5mm;
        }

        .info table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .info td {
            padding: .6mm 0;
            vertical-align: top;
        }

        .info td.lbl {
            width: 56%;
            font-weight: 700;
        }

        .info td.val::before {
            content: ": ";
        }

        /* ---------- Bảng theo dõi ---------- */
        table.log {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        table.log th,
        table.log td {
            border: .3mm solid #000;
            padding: 1.2mm 1.5mm;
            vertical-align: top;
        }

        table.log thead {
            display: table-header-group;
        }

        table.log th {
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            line-height: 1.2;
        }

        table.log tr {
            page-break-inside: avoid;
        }

        table.log tbody tr:nth-child(even) td {
            background: var(--row-alt);
        }

        table.log td.c {
            text-align: center;
        }

        table.log td.qty {
            text-align: right;
            white-space: nowrap;
        }

        .purpose {
            display: grid;
            grid-template-columns: 46mm 1fr;
            row-gap: 1.2mm;
        }

        .row-in td.act {
            font-weight: 700;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 4mm;
            font-size: 9pt;
            font-weight: 700;
        }

        .footer b {
            margin-left: 3mm;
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
        <div class="doc-head">
            <div class="brand">
                <img src="{{ asset('img/iconstella.svg') }}" alt="Stella">
                <span>STELLA</span>
            </div>
            <div class="doc-ref">
                @if (!empty($form['ref_sop']))
                    <div>Số SOP tham khảo/ Ref. SOP no.: {{ $form['ref_sop'] }}</div>
                @endif
                @if (!empty($form['format']))
                    <div>Số biểu mẫu/ Format No.: {{ $form['format'] }}</div>
                @endif
            </div>
        </div>

        <div class="doc-title">
            <div>{{ $form['title'] }}</div>
            <div>{{ $form['title_en'] }}</div>
        </div>

        <div class="info">
            @foreach (['left', 'right'] as $side)
                <table>
                    @foreach ($info[$side] as [$vi, $en, $value])
                        <tr>
                            <td class="lbl">{{ $vi }}/ {{ $en }}</td>
                            <td class="val">{{ trim((string) $value) !== '' ? $value : 'NA' }}</td>
                        </tr>
                    @endforeach
                </table>
            @endforeach
        </div>

        <table class="log">
            <thead>
                <tr>
                    <th style="width: 13mm">STT/<br>SrNo.</th>
                    <th style="width: 22mm">Ngày/<br>Date</th>
                    <th style="width: 22mm">Hoạt động/<br>Activity</th>
                    <th style="width: 22mm">Số lượng/<br>Quantity</th>
                    <th>Mục Đích Sử Dụng/<br>Used for</th>
                    <th style="width: 38mm">Người Thực hiện/<br>User</th>
                    <th style="width: 34mm">Ghi Chú/<br>Remark</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $index => $row)
                    <tr class="row-{{ $row['tone'] }}">
                        <td class="c">{{ $index + 1 }}</td>
                        <td class="c">{{ $row['date'] }}</td>
                        <td class="c act">{{ $row['label'] }}</td>
                        <td class="qty">{{ $row['amount'] }}&nbsp; {{ $unit }}</td>
                        <td>
                            <div class="purpose">
                                @foreach ($row['purpose'] as [$vi, $en, $value])
                                    <span>{{ $vi }}/ {{ $en }}:</span>
                                    <span>{{ $value }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td>{{ $row['user'] }}</td>
                        <td>{{ $row['remark'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="footer">
            <div>Người in/ Printed by:<b>{{ $printedBy }}</b></div>
            <div>Ngày in/ Printed date:<b>{{ $printedAt }}</b></div>
        </div>
    </div>
</body>

</html>
