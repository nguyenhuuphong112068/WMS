@include('pages.userGuide.shared.flowMapLink', ['lane' => 'noi-bo', 'no' => 3, 'label' => 'Đề nghị sử dụng nội bộ'])
@include('pages.userGuide.shared.flowMapLink', ['lane' => 'lien-phong-ban', 'no' => 2, 'label' => 'Đề nghị liên phòng ban'])

<p>Nơi <b>kho</b> làm việc: liệt kê các dòng đề nghị đã duyệt (nội bộ, và liên phòng ban gửi tới phòng mình) còn phải cấp.
    Cấp phát là <b>xuất kho</b>: tồn bị trừ ngay và hệ thống tự ghi vào <a href="#so-cap-phat">Sổ cấp phát</a>.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/material/cho-cap-phat.png', 'caption' => 'Màn hình Đề Nghị - Sử Dụng › Vật Tư › tab Chờ cấp phát'])

<h3>Cấp phát</h3>
<ol class="ug-steps">
    <li>Xem cột <b>Cần Soạn</b> và <b>Tồn Khả Dụng</b> để biết cần lấy bao nhiêu và kho còn đủ không.</li>
    <li>Cột <b>Cấp Phát</b> đã điền sẵn lô và số lượng theo FEFO/FIFO. Bấm nút bên cạnh để xem danh mục tồn của vật tư
        và chọn lô khác (nếu có quyền).</li>
    <li>Ra kệ lấy hàng, bấm <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-qrcode mr-1"></i>Quét mã x/n</span>
        cạnh nút Cấp Phát. Hộp <b>Quét Xác Nhận Mã Xuất Nhập</b> mở ra: quét nhãn QR của <b>từng</b> mã xuất nhập đang cấp (máy
        quét cầm tay hoặc camera). Mỗi dòng lô hiện chip <span class="ug-chip">Chưa quét</span> hoặc
        <span class="ug-chip is-success">Đã quét khớp</span>; số <i>x/n</i> trên nút là số mã đã quét khớp / số mã cần quét.</li>
    <li>Quét đủ mọi mã thì nút <span class="btn btn-sm btn-success ug-ui"><i class="fas fa-check mr-1"></i>Cấp Phát</span> mới mở,
        bấm để cấp. Đổi lô hoặc số lượng thì phải quét lại mã mới.</li>
</ol>

<div class="ug-callout is-warn">
    <i class="fas fa-qrcode"></i>
    <div>Bước quét mã giúp chắc chắn lấy <b>đúng lô thật trên kệ</b>. Chỉ áp dụng ở phòng cấp phát đã bật <b>In nhãn</b> (Dữ Liệu Gốc ›
        Phòng Ban; kho có máy in nhãn nên lô nào cũng có nhãn để quét); phòng chưa bật thì không có nút Quét mã, bấm Cấp Phát
        luôn. Áp dụng ở tab Chờ cấp phát, phiếu chi tiết đề nghị nội bộ và
        cấp phát đề nghị liên phòng ban (không áp cho bước gửi hiệu chuẩn). Chưa quét đủ mà vẫn gửi, hệ thống báo
        <i>"Chưa quét xác nhận mã xuất nhập ... Bấm "Quét mã" và quét đúng nhãn lô đang lấy trước khi cấp phát."</i></div>
</div>

<h3>Quy tắc khi cấp</h3>
<ul>
    <li>Không có quyền <b>Điều Chỉnh Mã Xuất Nhập Khi Cấp Phát Vật Tư</b>: chỉ cấp được từ đúng các lô hệ thống đề xuất.</li>
    <li>Không có quyền <b>Điều Chỉnh Số Lượng Khi Cấp Phát Vật Tư</b>: phải cấp đúng số đề xuất.</li>
    <li>Mỗi lô được cấp vượt tối đa <b>5%</b> so với phần còn hứa được (bù sai số cân, đong).</li>
    <li>Không cấp được lô <b>đã hết hạn</b>, lô của phòng khác, hoặc phần đang giữ cho việc khác (cách ly, hiệu chuẩn).</li>
    <li>Kho thiếu hàng thì cấp được bao nhiêu hay bấy nhiêu: dòng chuyển sang <b>Cấp phát một phần</b> và bấm
        <b>Cấp phát thêm</b> khi có hàng. Lọc <i>Thiếu hàng</i> để xem các dòng kho không đủ.</li>
    <li>Tồn chia lần lượt theo thứ tự phiếu: phiếu lập trước được giữ tồn trước.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-ruler-combined"></i>
    <div>Vật tư <b>Cần HC trước khi cấp phát</b> không cấp ngay được. Bấm <b>Đề nghị HC</b>, chọn người xác nhận và gửi hiệu chuẩn trước.
        Vật tư <b>Cần HC sau khi cấp phát</b> cấp bình thường, hệ thống tự sinh phiếu hiệu chuẩn. Xem <a href="#hieu-chuan">Hiệu Chuẩn Vật Tư</a>.</div>
</div>
