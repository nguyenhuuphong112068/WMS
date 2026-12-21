{{--
| NHẬP - IN NHÃN PHỤ HOÁ CHẤT
|
| Bố cục: trên cùng là tên hoá chất (dài thì xuống dòng); dưới bên trái là mã QR, bên phải là
| mã xuất nhập nằm trên định khu. Mã QR giống nhãn lô: nội dung = mã xuất nhập, có logo Stella.
|
| Khổ nhãn khai ở config('chemical.sub_label'), mọi kích thước tính theo mm. Cỡ chữ từng ô
| tự thu nhỏ cho vừa ô (script cuối trang). Mỗi lần in ghi audit log qua labelPrinted?type=sub.
|
| In một hoặc GỘP nhiều mã xuất nhập: $items = [['import', 'qr', 'copies'], ...], mỗi mã một
| khối .lbl-item (thanh công cụ chế độ $batch), có nút đổi sang Nhãn lô cùng các mã. Cỡ ô QR
| (theo số module của từng mã) đặt bằng biến CSS trên từng .label.
--}}

@php
    $lblWidth = $label['width_mm'];
    $lblHeight = $label['height_mm'];

    // Ảnh SVG gồm cả vùng trắng: nới ra để phần MÃ in đúng qr_size_mm (cùng cách nhãn lô)
    $qrSize = $label['qr_size_mm'];
    $qrLogoMm = round($qrSize * 0.2, 2);

    $lblFirst = $items->first()['import'];
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Nhãn phụ hoá chất - {{ $items->count() > 1 ? $items->count() . ' mã' : $lblFirst->code }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/iconstella.svg') }}">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #E9EEF3;
            color: #000;
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
        }

        .label {
            width: {{ $lblWidth }}mm;
            height: {{ $lblHeight }}mm;
            margin: 18px auto;
            background: #fff;
            border: 0.25mm solid #000;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .15);
        }

        .row {
            display: flex;
            border-bottom: 0.25mm solid #000;
        }

        .row:last-child {
            border-bottom: 0;
        }

        .cell {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.5mm 1mm;
            border-right: 0.25mm solid #000;
            overflow: hidden;
            text-align: center;
            font-weight: 700;
            line-height: 1.15;
        }

        .cell:last-child {
            border-right: 0;
        }

        .name {
            flex: 1;
            min-height: 0;
        }

        .name .cell {
            flex: 1;
            font-size: 4.8mm;
        }

        /* Phần dưới: QR (góc trái) + mã xuất nhập trên, định khu dưới (bên phải) */
        .bottom {
            height: var(--qr-cell);
            flex: none;
        }

        .qr {
            width: var(--qr-cell);
            flex: none;
            padding: 0;
        }

        .ids {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .ids .cell {
            flex: 1 1 0;
            min-height: 0;
            border-right: 0;
        }

        .code {
            font-size: 5mm;
            white-space: nowrap;
            border-bottom: 0.25mm solid #000;
        }

        .location {
            font-size: 5mm;
        }

        .location .part {
            white-space: nowrap;
        }

        /* Ảnh QR + logo Stella chồng chính giữa */
        .qr-wrap {
            position: relative;
            width: var(--qr-box);
            height: var(--qr-box);
        }

        .qr-wrap svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .qr-logo-box {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            padding: 0.3mm;
            background: #fff;
        }

        .qr-logo-box svg {
            width: {{ $qrLogoMm }}mm;
            height: {{ round($qrLogoMm * 53 / 60, 2) }}mm;
            display: block;
        }

        .qr-empty {
            font-size: 2.4mm;
            font-weight: 700;
            color: #B91C1C;
        }

        /* ---------- Khi in: đúng khổ nhãn, không lề, không thanh công cụ ---------- */
        @media print {
            @page {
                size: {{ $lblWidth }}mm {{ $lblHeight }}mm;
                margin: 0;
            }

            html, body {
                width: {{ $lblWidth }}mm;
                height: {{ $lblHeight }}mm;
                background: #fff;
            }

            .label {
                width: 100%;
                height: 100%;
                margin: 0;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>

    @include('pages.import.shared.labelToolbar', [
        'batch' => true,
        'typeSwitch' => [
            ['label' => 'Nhãn lô', 'url' => route('pages.import.chemicalImport.label', ['ids' => $ids]), 'active' => false],
            ['label' => 'Nhãn phụ', 'url' => route('pages.import.chemicalImport.subLabel', ['ids' => $ids]), 'active' => true],
        ],
        'logUrl' => route('pages.import.chemicalImport.labelPrinted', ['type' => 'sub']),
        'backUrl' => route('pages.import.chemicalImport.list', ['tab' => 'book']),
        'maxCopies' => $maxCopies,
        'lblWidth' => $lblWidth,
        'lblHeight' => $lblHeight,
        'dpi' => $label['dpi'],
        'printerNote' => 'Nhãn phụ - chọn máy in nhãn Zebra ZD421.',
    ])

    {{-- Mỗi mã xuất nhập một khối; thanh công cụ dựng đầu khối (số nhãn, bỏ mã) và nhân bản khi in --}}
    <div id="labelItems">
        @foreach ($items as $lblItem)
            @php
                $import = $lblItem['import'];
                $qr = $lblItem['qr'];

                // Ảnh SVG gồm cả vùng trắng: nới ra để phần MÃ in đúng qr_size_mm (cùng cách nhãn lô)
                $qrBoxMm = $qr['modules'] ? round($qrSize * ($qr['modules'] + 2 * $qr['border']) / $qr['modules'], 2) : $qrSize;
                $qrCellMm = round($qrBoxMm + 1.25, 2);   // ô vuông chứa QR ở góc trái dưới

                // Định khu dài chỉ xuống dòng sau dấu "/"
                $lblLocation = preg_split('~(?<=/)~u', (string) $import->location_code, -1, PREG_SPLIT_NO_EMPTY);
            @endphp
            <div class="lbl-item" data-id="{{ $import->id }}" data-code="{{ $import->code }}"
                data-name="{{ $import->chem_name }}" data-copies="{{ $lblItem['copies'] }}">
                <div class="label" style="--qr-box: {{ $qrBoxMm }}mm; --qr-cell: {{ $qrCellMm }}mm">

                    <div class="row name">
                        <div class="cell" data-fit><span>{{ $import->chem_name ?: '—' }}</span></div>
                    </div>

                    <div class="row bottom">
                        <div class="cell qr">
                            @if ($qr['svg'] !== '')
                                <div class="qr-wrap">
                                    {!! $qr['svg'] !!}
                                    <span class="qr-logo-box">
                                        @include('pages.import.shared.labelLogo')
                                    </span>
                                </div>
                            @else
                                <span class="qr-empty">Mã "{{ $import->code }}" không tạo được QR</span>
                            @endif
                        </div>

                        <div class="ids">
                            <div class="cell code" data-fit><span>{{ $import->code }}</span></div>
                            <div class="cell location" data-fit>
                                <span>@forelse ($lblLocation as $part)<span class="part">{{ $part }}</span><wbr>@empty—@endforelse</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Chạy ngay khi dựng xong các nhãn gốc (trước DOMContentLoaded) để thanh công cụ nhân bản /
         chụp in Zebra đúng cỡ chữ đã thu nhỏ (tối thiểu ~1mm) --}}
    <script>
        (function () {
            var MIN_PX = 3.8;

            document.querySelectorAll('#labelItems [data-fit]').forEach(function (cell) {
                var text = cell.firstElementChild;
                var style = getComputedStyle(cell);
                var px = function (prop) { return parseFloat(style[prop]) || 0; };
                var box = cell.getBoundingClientRect();
                // Đo số lẻ và chừa 1px: làm tròn sẽ tưởng dòng chữ đầy ngang ô là tràn rồi ép về 1 dòng
                var maxW = box.width - px('paddingLeft') - px('paddingRight') - px('borderLeftWidth') - px('borderRightWidth') + 1;
                var maxH = box.height - px('paddingTop') - px('paddingBottom') - px('borderTopWidth') - px('borderBottomWidth') + 1;
                var size = px('fontSize');
                var over = function () {
                    var t = text.getBoundingClientRect();
                    return t.width > maxW || t.height > maxH || text.scrollWidth > Math.ceil(maxW);
                };

                while (size > MIN_PX && over()) {
                    size -= 0.3;
                    cell.style.fontSize = size + 'px';
                }
            });
        })();
    </script>

</body>

</html>
