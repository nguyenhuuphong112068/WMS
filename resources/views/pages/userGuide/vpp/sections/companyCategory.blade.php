<p>Mô tả <b>bản chất</b> của VPP, dùng chung cho toàn công ty. Mỗi dòng là một <b>Tên VPP</b> (một tên chỉ có
    một mã, VPP không khai nhà sản xuất). Các phòng chỉ dùng được VPP đã có ở đây. Danh mục này <b>không qua bước duyệt</b>: thêm là dùng
    được ngay.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/danh-muc-cong-ty.png', 'caption' => 'Màn hình Danh Mục › VPP › tab Danh mục VPP công ty'])

<h3>Thêm nhiều mã một lần</h3>
<p>Hộp thoại <b>Thêm Danh Mục VPP Công Ty Mới</b> là một bảng, <b>mỗi dòng là một mã VPP</b>. Bấm <b>Lưu</b> một lần là
    thêm được tất cả các dòng.</p>
<ol class="ug-steps">
    <li>Bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus"></i> Thêm mới</span>, hộp thoại mở sẵn một dòng trống.</li>
    <li>Nếu nhiều mã cùng đơn vị / nhóm mua hàng: chọn trước ở hàng <b>Điền nhanh cho mọi dòng</b> (ngay dưới tiêu đề
        bảng). Giá trị chọn ở đây áp ngay cho mọi dòng đang có và điền sẵn cho dòng thêm sau.</li>
    <li>Bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus"></i> Thêm dòng</span> để thêm mã, hoặc
        <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-clone"></i></span> ở một dòng để nhân bản dòng đó
        (giữ đơn vị, nhóm mua hàng - chỉ cần chọn lại tên). Nút
        <span class="btn btn-sm btn-outline-danger ug-ui"><i class="fas fa-trash-alt"></i></span> bỏ dòng.</li>
    <li>Bấm <b>Lưu</b>. Mã cấp liên tiếp theo thứ tự dòng (cột <b>Mã</b> là mã dự kiến). Dòng để trống hoàn toàn được bỏ qua.</li>
</ol>
<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Chỉ cần <b>một dòng lỗi</b> là không dòng nào được lưu: hộp thoại mở lại với đủ các dòng vừa nhập, lỗi ghi theo
        <b>"Dòng N: ..."</b> ở đầu hộp thoại và dòng lỗi tô nền đỏ nhạt. Sửa xong bấm Lưu lại. Mỗi lần lưu tối đa 200 dòng.</div>
</div>

<h3>Các ô nhập (mỗi dòng)</h3>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/danh-muc-cong-ty-form.png', 'caption' => 'Hộp thoại thêm mới - Danh Mục VPP Công Ty'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Mã', false, 'Hệ thống tự sinh khi lưu, dạng <span class="ug-key">P00001</span> (mã chuyển từ Vật Tư giữ phần số, đổi chữ M thành P).'],
    ['Tên VPP', true, 'Chọn từ <b>Dữ Liệu Gốc › VPP › Tên VPP</b> (đã duyệt), danh sách tên riêng của VPP, không dùng chung với Tên Vật Tư. Tên đã có mã thì báo <i>"Tên VPP này đã có trong danh mục."</i>; hai dòng cùng tên báo <i>"Trùng tên VPP với dòng N."</i>'],
    ['Đơn Vị Tính', true, '<b>Cả công ty dùng chung một đơn vị</b> cho mỗi mã VPP: mọi phòng nhập, xuất, ghi tồn, mua hàng theo đơn vị này. Phòng không tự đổi đơn vị.'],
    ['Nhóm Mua Hàng', true, 'Mỗi VPP thuộc đúng một nhóm theo <b>cách mua hàng</b>:<ul class="mb-0">'
        . collect(\App\Support\VppClassification::CRITERIA['group']['options'])->map(fn ($name) => '<li>' . e($name) . '</li>')->implode('')
        . '</ul>'],
]])

<h3>Bộ lọc và cột trên bảng</h3>
<ul>
    <li>Cột <b>Đơn Vị</b> và <b>Nhóm Mua Hàng</b> (chip ngắn, rê chuột để xem tên đầy đủ). Bộ lọc <b>Nhóm mua hàng</b> trên thanh công
        cụ thu gọn bảng theo từng nhóm hoặc <i>Chưa phân loại</i>.</li>
    <li>Cột <b>Sử Dụng</b> cho biết mã đang dùng hay đã khoá; phòng nào cũng tự có dòng của mã này ở tab
        <a href="#vat-tu-cua-phong">VPP của phòng</a>.</li>
    <li>VPP <b>không có</b> Part Number, Thông Tin Kỹ Thuật và Thời Gian Đặt Hàng (khác Vật Tư) - không có hộp thoại điều chỉnh
        thời gian đặt hàng, Trang chủ không có thẻ "chờ khai thời gian đặt hàng" cho VPP.</li>
</ul>

<h3>Nhóm mua hàng ảnh hưởng tới đâu?</h3>
<ul>
    <li><b>Trình ký Đề nghị VPP</b>: Nhóm Mua Hàng (cùng Phân Loại Của Phòng) là tiêu chí điều kiện để xác định vai trò nào phải ký.</li>
    <li><b>Bộ phận mua hàng</b>: không chọn trên form - mọi VPP do <b>phòng Hành Chính</b> mua và kho VPP cấp phát, nên mọi mã đều đưa được vào <a href="#de-nghi-vpp">Đề nghị VPP đến HC</a>.</li>
    <li>VPP không có tiêu chí "Cần hiệu chuẩn" nên không qua bước QA hiệu chuẩn như Vật Tư.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Mã mới <b>dùng được ngay sau khi Lưu</b>, sửa cũng có hiệu lực ngay: bảng không có cột Duyệt, nút Duyệt hay bộ lọc trạng
        thái duyệt, Trang chủ không có thẻ chờ duyệt danh mục VPP (khác Vật Tư, Hoá Chất, Chất Chuẩn). Vì vậy hãy kiểm tra kỹ
        trước khi Lưu. Sửa và Khoá bắt buộc ghi <b>lý do điều chỉnh</b>, mọi thay đổi đều lưu lịch sử. Riêng <b>Tên VPP</b> ở Dữ Liệu
        Gốc vẫn phải được duyệt trước khi chọn vào danh mục.</div>
</div>
