{{--
| PHÂN QUYỀN - IN DANH SÁCH USER (QA-SOP-081, biểu mẫu QA/F/067-03)
|
| Trang in độc lập, KHÔNG dùng layout.master, khổ A4 ngang. Thanh công cụ (ẩn khi in) lọc theo phòng
| ban chính của user và tuỳ chọn kèm tài khoản đã vô hiệu. Cột Cấp độ = các nhóm quyền của user, trong
| ngoặc là phòng ban được giới hạn (không ghi = mọi phòng). Cột Mã số nhân viên để trống ghi tay.
--}}
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Danh sách user CMS{{ $department ? ' - ' . $department->shortName : '' }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm 10mm 12mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arimo, Arial, sans-serif; font-size: 10pt; color: #000; margin: 0; background: #F5F9FD; }
        .sheet { background: #fff; max-width: 277mm; margin: 16px auto; padding: 10mm; box-shadow: 0 2px 10px rgba(0, 0, 0, .08); border-radius: 8px; }
        .toolbar { max-width: 277mm; margin: 16px auto 0; display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
            background: #fff; padding: 12px 16px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0, 0, 0, .08); }
        .toolbar label { font-weight: 600; color: #2D3748; display: flex; align-items: center; gap: 6px; }
        .toolbar select { padding: 6px 10px; border: 1px solid #9CC7EE; border-radius: 8px; font: inherit; }
        .toolbar button { border: 0; border-radius: 8px; padding: 8px 16px; font: inherit; font-weight: 600; cursor: pointer;
            transition: all .2s; }
        .toolbar .btn-print { background: #2E7BC4; color: #fff; margin-left: auto; }
        .toolbar .btn-print:hover { background: #1F5E9E; transform: translateY(-1px); }
        .toolbar .btn-filter { background: #EAF3FC; color: #2E7BC4; }
        .head { display: grid; grid-template-columns: 60mm 1fr 60mm; align-items: center; border-bottom: 1px solid #000; padding-bottom: 4mm; }
        .head img { height: 12mm; }
        .head .title { text-align: center; }
        .head .title h1 { font-size: 14pt; margin: 0; }
        .head .title div { font-size: 10pt; font-style: italic; }
        .head .form { text-align: right; font-size: 10pt; }
        .meta { display: flex; justify-content: space-between; margin: 4mm 0 3mm; }
        table.list { width: 100%; border-collapse: collapse; }
        table.list th, table.list td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        table.list th { font-weight: 700; text-align: center; background: #fff; }
        table.list td.c { text-align: center; }
        table.list thead { display: table-header-group; }
        table.list tr { break-inside: avoid; }
        .level div + div { margin-top: 2px; }
        .sign { width: 100%; border-collapse: collapse; margin-top: 8mm; break-inside: avoid; }
        .sign td { width: 33.33%; text-align: center; vertical-align: top; padding: 2px 6px; }
        .sign .space { height: 22mm; }
        .note { margin-top: 3mm; font-size: 10pt; font-style: italic; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; border-radius: 0; }
        }
    </style>
</head>

<body>
    <form class="toolbar" method="GET" action="{{ route('pages.user.user.print') }}">
        <label>Phòng ban
            <select name="department_id">
                <option value="">Tất cả phòng ban</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}" @selected($departmentId == $d->id)>{{ $d->shortName }} - {{ $d->name }}</option>
                @endforeach
            </select>
        </label>
        <label><input type="checkbox" name="inactive" value="1" @checked($withInactive)> Kèm tài khoản đã vô hiệu</label>
        <button type="submit" class="btn-filter">Lọc</button>
        <button type="button" class="btn-print" onclick="window.print()">In danh sách</button>
    </form>

    <div class="sheet">
        <div class="head">
            <div><img src="{{ asset('img/iconstella.svg') }}" alt="STELLA"></div>
            <div class="title">
                <h1>DANH SÁCH USER PHẦN MỀM CMS</h1>
                <div>List of users – CMS (Hệ Thống Quản Lý Vật Tư Tiêu Hao)</div>
            </div>
            <div class="form">Số SOP đối chiếu: QA-SOP-081<br>Theo biểu mẫu: QA/F/067-03</div>
        </div>

        <div class="meta">
            <div>Phòng ban/ Department: <b>{{ $department ? $department->shortName . ' - ' . $department->name : 'Tất cả phòng ban' }}</b></div>
            <div>Cập nhật lần thứ/ Time of update: ……..</div>
            <div>Ngày xuất từ hệ thống: <b>{{ now()->format('d/m/Y H:i') }}</b> · Người xuất: <b>{{ session('user')['fullName'] ?? '' }}</b></div>
        </div>

        <table class="list">
            <thead>
                <tr>
                    <th style="width: 10mm">STT<br>Sr. No.</th>
                    <th style="width: 48mm">Tên người sử dụng<br>Full name</th>
                    <th style="width: 24mm">Mã số nhân viên<br>Employee ID</th>
                    <th style="width: 30mm">Tên đăng nhập<br>User name</th>
                    <th style="width: 24mm">Phòng ban<br>Department</th>
                    <th>Cấp độ<br>Level</th>
                    <th style="width: 40mm">Ghi chú<br>Remark</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td class="c">{{ $loop->iteration }}</td>
                        <td>{{ $u->fullName }}</td>
                        <td></td>
                        <td>{{ $u->userName }}</td>
                        <td class="c">{{ $u->department }}</td>
                        <td class="level">
                            @foreach ($levels[$u->id] ?? [] as $level)
                                <div>{{ $level }}</div>
                            @endforeach
                        </td>
                        <td>
                            Tạo ngày {{ \Carbon\Carbon::parse($u->created_at)->format('d/m/Y') }}
                            @if (! $u->isActive)
                                <br><b>Đã vô hiệu</b> ({{ \Carbon\Carbon::parse($u->updated_at)->format('d/m/Y') }})
                            @elseif ($u->locked_until && \Carbon\Carbon::parse($u->locked_until)->isFuture())
                                <br><b>Đang khoá</b> tới {{ \Carbon\Carbon::parse($u->locked_until)->format('d/m/Y H:i') }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="c">Không có user nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="note">Tổng số: {{ $users->count() }} user. Cấp độ là nhóm quyền trong CMS; trong ngoặc là phòng ban được giới hạn, không ghi là áp dụng mọi phòng ban.</div>

        <table class="sign">
            <tr>
                <td>Ngày / Date: ……………..</td>
                <td>Ngày / Date: ……………..</td>
                <td>Ngày / Date: ……………..</td>
            </tr>
            <tr>
                <td><b>Người lập / Prepared by</b></td>
                <td><b>Người kiểm tra / Reviewed by</b></td>
                <td><b>ĐBCL duyệt / Approved by QA</b></td>
            </tr>
            <tr>
                <td class="space"></td>
                <td class="space"></td>
                <td class="space"></td>
            </tr>
        </table>
    </div>
</body>

</html>
