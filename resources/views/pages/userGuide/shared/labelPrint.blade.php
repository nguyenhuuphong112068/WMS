{{-- Mục "Trang in nhãn" dùng chung cho Vật Tư / VPP / Hoá Chất (pages.import.shared.labelToolbar). --}}
<p>Bấm nút in nhãn mở một trang riêng: phía trên là thanh công cụ (số lượng nhãn, máy in, nút in), phía dưới là nhãn xem trước.
    Có thể in từ <b>máy tính lẫn tablet</b>, không cần cài gì nếu dùng máy in mạng.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/chemical/so-nhap-in-nhan.png', 'caption' => 'Thanh công cụ trang in nhãn nhập hoá chất: đổi Nhãn lô / Nhãn phụ, tổng số mã · số nhãn, ô Máy in và trạng thái'])
<ol class="ug-steps">
    <li>Nhập số nhãn cần in (nút <span class="ug-key">−</span> / <span class="ug-key">+</span> hoặc gõ số). Trang in nhãn nhập
        <b>Vật Tư / Hoá Chất</b> có ô số nhãn riêng cho từng mã xuất nhập (mặc định 1 nhãn mỗi mã, in được nhiều mã một lần); các trang
        in khác (nhãn VPP, nhãn cấp phát, nhãn cách ly) có một ô <b>Số lượng nhãn</b> trên thanh công cụ.</li>
    <li>Chọn <b>Máy in</b>:
        <ul>
            <li>Máy có đuôi <b>· Mạng</b>: máy Zebra nối mạng, máy chủ WMS gửi lệnh in giúp nên tablet cũng in được.</li>
            <li>Máy còn lại: máy Zebra cắm USB vào máy tính đang dùng, qua phần mềm <b>Zebra Browser Print</b>.</li>
        </ul>
        Thiết bị <b>nhớ máy đã chọn</b> cho lần sau. Không thấy máy đã nhớ thì hệ thống bắt chọn lại, không tự chuyển sang máy khác.
        Nút <span class="ug-key">&#8635;</span> dò lại máy in.</li>
    <li>Xem trạng thái cạnh ô Máy in: máy mạng hiện <i>sẵn sàng</i> hoặc lỗi thật của máy như <i>hết tem, hết ribbon, đang mở nắp, đang
        tạm dừng</i>, <i>Server không kết nối được máy in</i>; máy cắm USB hiện <i>USB</i>.</li>
    <li>Bấm <b>In ra máy Zebra</b>. Nút <b>In bằng trình duyệt</b> dành cho khi không có máy Zebra nào: mở hộp thoại in của trình duyệt, đặt
        khổ giấy đúng số ghi trên trang, lề None, bỏ tick Headers and footers.</li>
</ol>
<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Máy in mạng đang lỗi thì hệ thống báo <i>"Chưa in: ..."</i> và <b>không ghi nhật ký</b>: thay tem, đóng nắp... rồi bấm in lại. Báo
        <i>"Máy in đang bận in lệnh khác"</i> thì chờ vài giây. Báo <i>"Mất kết nối khi đang gửi lệnh"</i> thì xem tem đã ra chưa trước khi
        in lại để khỏi dán thừa nhãn.</div>
</div>
