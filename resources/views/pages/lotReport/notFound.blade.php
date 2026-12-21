{{-- Phiếu theo dõi sử dụng: không tìm thấy mã xuất nhập / mã ống chuẩn (LotReportController::show) --}}
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Không tìm thấy mã {{ $code }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/iconstella.svg') }}">
    <link rel="stylesheet" href="{{ asset('dataTable/plugins/fontawesome-free/css/all.min.css') }}">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F5F9FD;
            font-family: Arial, sans-serif;
            color: #2D3748;
        }

        .box {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(46, 123, 196, .12);
            padding: 32px 40px;
            text-align: center;
            max-width: 480px;
        }

        .box i {
            font-size: 40px;
            color: #F59E0B;
        }

        .box h1 {
            font-size: 18px;
            letter-spacing: 1px;
            color: #2E7BC4;
            text-transform: uppercase;
        }

        .box code {
            background: #EAF3FC;
            color: #1F5E9E;
            padding: 2px 8px;
            border-radius: 6px;
        }
    </style>
</head>

<body>
    <div class="box">
        <i class="fas fa-search"></i>
        <h1>Không tìm thấy mã</h1>
        <p>Không có phiếu nhập nào mang mã <code>{{ $code }}</code> trong cơ sở dữ liệu của nhà máy đang dùng.</p>
    </div>
</body>

</html>
