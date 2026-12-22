@include('pages.userGuide.shared.flowMapLink', ['lane' => 'cach-ly', 'no' => 4, 'label' => 'Cách ly - Loại bỏ - Huỷ'])

<p>Xử lý vật tư <b>hỏng, ẩm mốc, rách bao bì, hết hạn</b> theo 3 bước. Từ bước 1 hàng đã bị trừ tồn nên không ai cấp phát
    hay chuyển đi được nữa.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/material/cach-ly.png', 'caption' => 'Màn hình Đề Nghị - Sử Dụng › Vật Tư › tab Cách ly - Loại bỏ - Huỷ'])

<ol class="ug-steps">
    <li><b>Cách ly</b>: bấm <span class="btn btn-sm btn-danger ug-ui"><i class="fas fa-biohazard mr-1"></i> Cách ly vật tư hỏng</span>,
        chọn các mã xuất nhập (lọc được theo hạn dùng: đã hết hạn, sát hạn, cận hạn), số lượng, <b>Định khu Cách Ly Chờ Quyết Định</b>
        và <b>Lý do cách ly</b>.</li>
    <li><b>Quyết định</b> (quyền <i>Quyết Định Loại Bỏ Vật Tư Hỏng</i>), ghi căn cứ và nhập lại mật khẩu:
        <ul>
            <li><b>Loại bỏ</b>: hàng chuyển sang định khu <b>Loại Bỏ/Chờ Huỷ</b>, không thể quay lại kho.</li>
            <li><b>Trả về kho</b>: vật tư đạt, chọn định khu trả về; tồn được cộng lại và dùng bình thường.</li>
        </ul>
    </li>
    <li><b>In nhãn Loại bỏ - Chờ huỷ</b>: ở nhóm <b>Đã loại bỏ - chờ huỷ</b>, bấm
        <span class="btn btn-sm btn-outline-secondary ug-ui"><i class="fas fa-qrcode"></i></span> cạnh nút
        <span class="btn btn-sm btn-danger ug-ui"><i class="fas fa-fire"></i></span> Ghi nhận huỷ để mở trang in nhãn dán lên hàng đang
        chờ huỷ: tên vật tư, dải đen <b>LOẠI BỎ - CHỜ HUỶ</b> + mã phiếu cách ly, người / ngày quyết định, ngày cách ly, hạn dùng, số
        lượng, vị trí, lý do và <b>mã QR</b> là mã xuất nhập. Chọn máy in như ở <a href="#in-nhan">Trang in nhãn</a>. Cần quyền
        <i>Cách Ly / Huỷ Vật Tư Hỏng</i>; mỗi lần in ghi Audit Trail. Nhãn chỉ in được khi phiếu còn ở trạng thái Loại bỏ - Chờ huỷ, và nút chỉ hiện ở phòng bật <b>In nhãn</b> (Dữ Liệu Gốc › Phòng Ban).</li>
    <li><b>Huỷ</b>: khi đã tiêu huỷ thực tế, chọn các mục rồi bấm
        <span class="btn btn-sm btn-outline-danger ug-ui"><i class="fas fa-fire mr-1"></i> Huỷ mục đã chọn</span>, ghi phương pháp huỷ,
        ghi chú và nhập lại mật khẩu. Bước này không làm thay đổi tồn.</li>
</ol>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Vật tư <a href="#hieu-chuan">hiệu chuẩn Không đạt</a> tự vào bước Cách ly mà không cần thao tác. Định khu Cách Ly Chờ Quyết Định
        và Loại Bỏ/Chờ Huỷ là các vị trí đã gán phân loại tương ứng ở <b>Dữ Liệu Gốc › Định Khu</b>.</div>
</div>
