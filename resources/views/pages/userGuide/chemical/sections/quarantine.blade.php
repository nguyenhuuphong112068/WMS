<p>Xử lý hoá chất <b>hỏng, hết hạn, biến chất</b> theo 3 bước. Từ bước 1 hàng đã bị trừ tồn nên không dùng hay chuyển đi được nữa.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/chemical/cach-ly.png', 'caption' => 'Màn hình Đề Nghị - Sử Dụng › Hoá Chất › tab Cách ly - Loại bỏ - Huỷ'])

<ol class="ug-steps">
    <li><b>Cách ly</b>: mở <b>Tồn Kho Hoá Chất</b> (tab Theo mã xuất nhập hoặc Cận hạn dùng), bấm nút <b>Cách ly</b> trên lô, nhập
        <b>Số lượng cách ly</b>, chọn <b>Định khu Cách Ly Chờ Quyết Định</b> và ghi <b>Lý do cách ly</b>.</li>
    <li><b>Quyết định</b> (quyền <i>Quyết Định Loại Bỏ Hoá Chất Hỏng</i>), ghi căn cứ và nhập lại mật khẩu:
        <ul>
            <li><b>Loại bỏ</b>: hàng chuyển sang định khu <b>Loại Bỏ/Chờ Huỷ</b>, không thể quay lại kho.</li>
            <li><b>Trả về kho</b>: hoá chất đạt, tồn được cộng lại.</li>
        </ul>
    </li>
    <li><b>In nhãn Loại bỏ - Chờ huỷ</b>: ở nhóm <b>Đã loại bỏ - chờ huỷ</b>, bấm
        <span class="btn btn-sm btn-outline-secondary ug-ui"><i class="fas fa-qrcode"></i></span> cạnh nút
        <span class="btn btn-sm btn-danger ug-ui"><i class="fas fa-fire"></i></span> Ghi nhận huỷ để mở trang in nhãn dán lên hàng đang
        chờ huỷ: tên hoá chất, dải đen <b>LOẠI BỎ - CHỜ HUỶ</b> + mã phiếu cách ly, người / ngày quyết định, ngày cách ly, hạn dùng, số
        lượng, vị trí, lý do và <b>mã QR</b> là mã xuất nhập. Chọn máy in như ở <a href="#in-nhan">Trang in nhãn</a>. Cần quyền
        <i>Cách Ly / Huỷ Hoá Chất Hỏng</i>; mỗi lần in ghi Audit Trail. Nhãn chỉ in được khi phiếu còn ở trạng thái Loại bỏ - Chờ huỷ, và nút chỉ hiện ở phòng bật <b>In nhãn</b> (Dữ Liệu Gốc › Phòng Ban).
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/chemical/cach-ly-loai-bo.png', 'caption' => 'Nhóm Loại bỏ - Chờ huỷ: nút in nhãn (mã QR) cạnh nút Ghi nhận huỷ'])</li>
    <li><b>Huỷ</b>: khi đã tiêu huỷ thực tế, tick các phiếu chờ huỷ, bấm
        <span class="btn btn-sm btn-outline-danger ug-ui"><i class="fas fa-fire mr-1"></i> Huỷ mục đã chọn</span>, ghi phương pháp huỷ và nhập lại
        mật khẩu. Bước này không làm thay đổi tồn.</li>
</ol>
