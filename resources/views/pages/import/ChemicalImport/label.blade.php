{{--
| NHẬP - IN NHÃN DÁN LÔ HOÁ CHẤT
|
| Trang in độc lập, KHÔNG dùng layout.master để bản in không dính menu / topNAV.
| Khổ giấy = khổ cuộn tem khai ở config/chemical.php (media_*_mm), khung nhãn nhỏ hơn nên
| chừa lề trắng quanh nhãn (lề trên margin_top_mm) cho khỏi mất viền; bấm In là ra
| thẳng nhãn trên máy in nhãn (Zebra ZD421), không phải căn lại trên khổ A4.
|
| Mọi kích thước bên trong tính theo mm để in ra đúng bằng nhãn thật, không phụ thuộc
| độ phân giải màn hình. Mã QR là SVG co giãn nên in ở 203dpi hay 300dpi đều sắc nét.
|
| Bố cục (chỉ tiếng Việt): dòng số biểu mẫu -> tên hoá chất -> dải cảnh báo an toàn -> phần
| dưới giống nhãn lô vật tư: trái là thông tin (ngày nhập, hạn dùng, người nhập, vị trí), góc
| dưới phải là MÃ QR có logo Stella ở giữa (App\Support\QrCode, mức sửa lỗi Q) và mã xuất nhập
| ngay dưới QR. Cạnh mã QR khai ở config('chemical.label.qr_size_mm').
|
| Số lượng nhãn cần in chọn trên thanh công cụ (pages.import.shared.labelToolbar) và
| mỗi lần in được ghi vào audit log qua pages.import.chemicalImport.labelPrinted.
|
| In một hoặc GỘP nhiều mã xuất nhập: $items = [['import', 'qr', 'copies'], ...], mỗi mã một
| khối .lbl-item (thanh công cụ chế độ $batch), có nút đổi sang Nhãn phụ cùng các mã. Giá trị
| phụ thuộc từng mã (cỡ chữ tên / mã, cỡ ô QR) đặt inline / biến CSS trên từng .label.
--}}

@php
    /** Ngày trên nhãn viết theo kiểu 19-Aug-26 cho khớp bản nhãn đang dùng. */
    $lblDate = fn($value) => $value ? \Carbon\Carbon::parse($value)->format('d-M-y') : '';

    $lblWidth = $label['width_mm'];
    $lblHeight = $label['height_mm'];
    $mediaW = $label['media_width_mm'] ?? $lblWidth;
    $mediaH = $label['media_height_mm'] ?? $lblHeight;
    $marginTop = $label['margin_top_mm'] ?? ($mediaH - $lblHeight) / 2;

    $lblSafetyWarnings = \App\Support\ChemicalCompatibility::labels();

    // $qrSize = cạnh phần MÃ QR (mm), chưa tính vùng trắng - cùng cho mọi nhãn
    $qrSize = $label['qr_size_mm'] ?? 12;
    $qrLogoMm = round($qrSize * 0.2, 2);     // logo Stella ~20% cạnh mã (an toàn với ECC Q)

    // Giá trị dài (người nhập) thì thu nhỏ chữ, cho xuống 2 dòng; còn tràn ô thì labelFit thu tiếp
    $lblValSize = function ($value) {
        $n = mb_strlen(trim((string) $value));
        return $n > 30 ? 1.7 : ($n > 22 ? 1.9 : ($n > 16 ? 2.0 : 2.5));
    };

    $lblFirst = $items->first()['import'];
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Nhãn lô hoá chất - {{ $items->count() > 1 ? $items->count() . ' mã' : $lblFirst->code }}</title>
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

        /* ---------- Nhãn ---------- */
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
            padding: 0.6mm 1mm;
            border-right: 0.25mm solid #000;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
        }

        .cell:last-child {
            border-right: 0;
        }

        /* Dòng đầu: số biểu mẫu - chữ nhỏ in nghiêng, liền khối với dòng tên (không kẻ ngang) */
        .form-no {
            font-size: 1.1mm;
            font-weight: 600;
            font-style: italic;
            border-bottom: 0;
        }

        .form-no .cell {
            flex: 1;
            text-align: right;
            padding: 0.4mm 1mm 0;
        }

        /* Dòng tên hoá chất */
        .name {
            flex: 1;
            align-items: center;
            text-align: center;
            font-weight: 700;
            line-height: 1.15;
        }

        /* Dải cảnh báo an toàn */
        .warning {
            padding: 0.8mm 1mm;
            text-align: center;
            font-size: 2.6mm;
            font-weight: 700;
        }

        /* Tên của từng ô thông tin */
        .caption {
            font-size: 1.9mm;
            font-weight: 600;
            line-height: 1.2;
        }

        .value {
            font-size: 2.5mm;
            font-weight: 700;
            line-height: 1.2;
        }

        /* ---------- Phần dưới: thông tin (trái) + QR (góc dưới phải) ---------- */
        .bottom {
            flex: 1;
            min-height: 0;
        }

        .info {
            flex: 1;
            display: flex;
            flex-direction: column;
            border-right: 0.25mm solid #000;
            min-width: 0;
        }

        .info .line {
            flex: 1;
            display: flex;
            border-bottom: 0.25mm solid #000;
            min-height: 0;
        }

        .info .line:last-child {
            border-bottom: 0;
        }

        .info .line .cell {
            padding: 0.3mm 1mm;
        }

        .info .line .cell:first-child {
            width: 15.5mm;
            flex: none;
            white-space: nowrap;
        }

        .info .line .cell:last-child {
            flex: 1;
            text-align: center;
            align-items: center;
        }

        .info .caption {
            font-size: 2mm;
            line-height: 1.12;
        }

        .info .value {
            line-height: 1.1;
            word-break: break-word;
        }

        .qr {
            width: var(--qr-cell);
            flex: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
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

        /* Mã xuất nhập ngay dưới QR */
        .qr-code {
            width: 100%;
            text-align: center;
            font-weight: 700;
            margin-top: 0.4mm;
            white-space: nowrap;
            letter-spacing: -0.02mm;
            line-height: 1.05;
        }

        .qr-empty {
            text-align: center;
            font-size: 1.6mm;
            font-weight: 700;
            color: #B91C1C;
            padding: 0 0.5mm;
        }

        /* ---------- Khi in: đúng khổ cuộn tem, không thanh công cụ ---------- */
        @media print {
            @page {
                size: {{ $mediaW }}mm {{ $mediaH }}mm;
                margin: 0;
            }

            /* Giấy = khổ cuộn tem; khung canh giữa theo bề ngang, lề trên theo margin_top_mm */
            html, body {
                width: {{ $mediaW }}mm;
                height: {{ $mediaH }}mm;
                background: #fff;
            }

            .label {
                margin: {{ $marginTop }}mm {{ ($mediaW - $lblWidth) / 2 }}mm {{ $mediaH - $lblHeight - $marginTop }}mm;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>

    @include('pages.import.shared.labelToolbar', [
        'batch' => true,
        'typeSwitch' => [
            ['label' => 'Nhãn lô', 'url' => route('pages.import.chemicalImport.label', ['ids' => $ids]), 'active' => true],
            ['label' => 'Nhãn phụ', 'url' => route('pages.import.chemicalImport.subLabel', ['ids' => $ids]), 'active' => false],
        ],
        'logUrl' => route('pages.import.chemicalImport.labelPrinted'),
        'backUrl' => route('pages.import.chemicalImport.list', ['tab' => 'book']),
        'maxCopies' => $maxCopies,
        'lblWidth' => $lblWidth,
        'lblHeight' => $lblHeight,
        'mediaW' => $mediaW,
        'mediaH' => $mediaH,
        'marginTop' => $marginTop,
        'dpi' => $label['dpi'] ?? 203,
        'printerNote' => 'Chọn máy in nhãn Zebra ZD421.',
    ])

    {{-- Mỗi mã xuất nhập một khối; thanh công cụ dựng đầu khối (số nhãn, bỏ mã) và nhân bản khi in --}}
    <div id="labelItems">
        @foreach ($items as $lblItem)
            @php
                $import = $lblItem['import'];
                $qr = $lblItem['qr'];

                // Cột safety_warning lưu mảng mã dạng JSON (giống classification), in ra thành chữ nối bằng " - "
                $lblWarningCodes = json_decode($import->safety_warning ?? '', true);
                $lblWarningCodes = is_array($lblWarningCodes) ? $lblWarningCodes : [];
                $lblWarningText = implode(' - ', array_map(fn ($code) => $lblSafetyWarnings[$code] ?? $code, $lblWarningCodes));
                // Nhãn cảnh báo theo Sơ đồ lưu trữ GHS dài hơn bộ mã cũ: nhiều cảnh báo thì thu nhỏ chữ cho khỏi tràn dải
                $lblWarningLength = mb_strlen($lblWarningText);
                $lblWarningSize = $lblWarningLength > 110 ? 1.7 : ($lblWarningLength > 75 ? 2.0 : ($lblWarningLength > 45 ? 2.3 : 2.6));

                // Tên hoá chất (chiếm trọn bề ngang nhãn) dài thì thu nhỏ chữ cho vừa thay vì tràn ra khỏi ô
                $lblName = $import->chem_name ?: '';
                $lblNameSize = mb_strlen($lblName) > 50 ? 2.4 : (mb_strlen($lblName) > 34 ? 2.9 : 3.5);

                // Mã xuất nhập nằm dưới QR, trong ô hẹp bằng bề rộng ô QR: giữ trên 1 dòng, mã dài thì thu nhỏ chữ
                $lblCodeLength = mb_strlen((string) $import->code);
                $lblCodeSize = $lblCodeLength > 17 ? 1.25 : ($lblCodeLength > 14 ? 1.45 : 1.7);

                // Bề rộng ảnh SVG phải cộng thêm viền để phần mã in ra đúng $qrSize mm dù QR bao nhiêu module
                $qrModules = $qr['modules'] ?? 0;
                $qrBorder = $qr['border'] ?? 0;
                $qrBoxMm = $qrModules ? round($qrSize * ($qrModules + 2 * $qrBorder) / $qrModules, 2) : $qrSize;
                $qrCellMm = round($qrBoxMm + 2, 1);      // ô chứa QR: ảnh QR + lề 1mm mỗi bên (dòng mã nằm dưới)
            @endphp
            <div class="lbl-item" data-id="{{ $import->id }}" data-code="{{ $import->code }}"
                data-name="{{ $lblName }}" data-copies="{{ $lblItem['copies'] }}">
                <div class="label" style="--qr-box: {{ $qrBoxMm }}mm; --qr-cell: {{ $qrCellMm }}mm">

                    <div class="row form-no">
                        <div class="cell">{{ $label['form_no'] }}</div>
                    </div>

                    <div class="row" style="height: 8mm">
                        <div class="cell name" data-fit style="font-size: {{ $lblNameSize }}mm"><span>{{ $lblName ?: '—' }}</span></div>
                    </div>

                    <div class="row">
                        <div class="cell warning" style="flex: 1; font-size: {{ $lblWarningSize }}mm">{{ $lblWarningText }}</div>
                    </div>

                    <div class="row bottom">
                        <div class="info">
                            <div class="line">
                                <div class="cell"><span class="caption">Ngày Nhập</span></div>
                                <div class="cell">
                                    <span class="value">{{ $lblDate($import->imported_date) }}</span>
                                </div>
                            </div>
                            <div class="line">
                                <div class="cell"><span class="caption">Hạn Dùng NSX</span></div>
                                <div class="cell">
                                    <span class="value">{{ $lblDate($import->expired_date) }}</span>
                                </div>
                            </div>
                            <div class="line">
                                <div class="cell"><span class="caption">Người Nhập</span></div>
                                <div class="cell" data-fit>
                                    <span class="value" style="font-size: {{ $lblValSize($import->imported_by) }}mm">{{ $import->imported_by }}</span>
                                </div>
                            </div>
                            <div class="line">
                                <div class="cell"><span class="caption">Vị Trí</span></div>
                                <div class="cell" data-fit>
                                    <span class="value" style="font-size: {{ $lblValSize($import->location_code) }}mm">{{ $import->location_code ?: '—' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="qr">
                            @if (!empty($qr['svg']))
                                <div class="qr-wrap">
                                    {!! $qr['svg'] !!}
                                    <span class="qr-logo-box">
                                        @include('pages.import.shared.labelLogo')
                                    </span>
                                </div>
                            @else
                                <span class="qr-empty">Mã "{{ $import->code }}" không tạo được QR</span>
                            @endif
                            <div class="qr-code" style="font-size: {{ $lblCodeSize }}mm">{{ $import->code }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @include('pages.import.ChemicalImport.labelFit')

</body>

</html>
