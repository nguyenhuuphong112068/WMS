@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p>Mỗi phòng khai <b>cách dùng riêng</b> của từng VPP: phân loại của phòng, ngưỡng tồn, chỗ để. Phòng <b>không phải tự thêm</b>
    VPP: thêm một mã ở <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a> là mọi phòng ban có ngay một dòng tương ứng, nên số
    mã của phòng luôn bằng số mã chung.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/vat-tu-cua-phong.png', 'caption' => 'Màn hình Danh Mục › VPP › tab VPP của phòng'])

<h3>Các cột trên bảng</h3>
<ul>
    <li><b>Nhóm Mua Hàng</b> và <b>Đơn Vị</b> lấy từ danh mục công ty (chỉ xem).</li>
    <li><b>Phân Loại Của Phòng</b>: bộ nhóm riêng phòng tự khai.</li>
    <li><b>Ngưỡng Tồn Tối Thiểu / Tối Đa</b>, <b>Định Khu</b> (hiện mọi mã vị trí đã khai), <b>Ghi Chú</b>: phần phòng tự sửa.</li>
    <li><b>Sử Dụng</b> theo trạng thái của mã ở danh mục công ty: <span class="ug-chip">Đang dùng</span> hoặc
        <span class="ug-chip is-danger">Đã khoá</span>. Bộ lọc <b>Sử dụng</b> lọc theo hai trạng thái này.</li>
</ul>

<h3>Sửa phần riêng của phòng</h3>
<ol class="ug-steps">
    <li>Bấm <span class="btn btn-sm btn-warning ug-ui"><i class="fas fa-edit"></i></span> ở dòng cần sửa.</li>
    <li>Sửa các ô trong bảng dưới đây, ghi <b>Lý Do Điều Chỉnh</b> rồi bấm Lưu. Bảng cập nhật ngay dòng vừa sửa, không tải lại trang.</li>
</ol>

@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/vat-tu-cua-phong-form.png', 'caption' => 'Hộp thoại sửa - VPP Của Phòng'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Phân Loại Của Phòng', false, 'Bộ nhóm riêng của phòng, khai ở <b>Dữ Liệu Gốc › Phân Loại</b>.'],
    ['Đơn Vị Tính', false, 'Chỉ hiện, không sửa: lấy theo <b>Danh mục VPP công ty</b>, cả công ty dùng chung một đơn vị nên không cần quy đổi đơn vị.'],
    ['Ngưỡng Tồn Tối Thiểu', false, 'Tồn xuống dưới mức này thì VPP tự vào <b>Danh sách VPP cần đề nghị Hành Chính</b> (<a href="#de-nghi-vpp">Đề nghị VPP đến HC</a>). Ở HC-Kho VPP, ngưỡng này được cộng vào cột Cần Mua của <a href="#can-du-tru">Tổng hợp đề nghị</a>. Để trống nếu chưa đặt.'],
    ['Ngưỡng Tồn Tối Đa', false, 'Tồn vượt mức này thì màn Nhập và Mua Hàng cảnh báo trữ quá nhiều.'],
    ['Định Khu', false, 'Vị trí <b>dự kiến</b> để VPP, chọn được <b>một hoặc nhiều</b> vị trí (gõ để tìm, hoặc bấm <b>Chọn trên 3D</b> để chọn ô trên kệ: bấm ô để chọn / bỏ, chọn được ở nhiều kệ, rồi bấm <b>Chọn N vị trí</b>). Định khu đầu tiên điền sẵn khi nhập; khi <a href="#cho-kiem-tra">kiểm tra Đạt</a> và tách lô, nút Thêm vị trí điền lần lượt các định khu tiếp theo.'],
    ['Ghi Chú', false, 'Ví dụ: chỉ dùng cho tổ Hoá Lý.'],
    ['Lý Do Điều Chỉnh', true, 'Ghi vào lịch sử thay đổi.'],
]])

<h3>Đề nghị mua hàng một VPP</h3>
<p>Nút <span class="btn btn-sm btn-outline-warning ug-ui"><i class="fas fa-bookmark"></i></span> ở dòng mở hộp <b>Đề nghị mua hàng VPP này?</b>:
    nhập số lượng cần đề nghị + lý do mua hàng. VPP được đưa vào <b>Danh sách VPP cần đề nghị Hành Chính</b> của tab
    <a href="#de-nghi-vpp">Đề nghị VPP đến HC</a>.
    Dòng mã đã khoá không có nút này.</p>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Tab làm việc trên <b>phòng ban đang chọn</b>. Không có nút Thêm mới hay Khoá ở tab này: muốn thêm hoặc ngừng dùng một
        VPP thì thêm / khoá mã ở <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a>, mọi phòng đổi theo.</div>
</div>
