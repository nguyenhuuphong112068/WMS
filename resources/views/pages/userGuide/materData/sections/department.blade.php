<p>Khai báo các phòng ban của từng công ty. Phòng ban là đơn vị sở hữu kho, danh mục hàng của phòng, tồn kho
    và phiếu nghiệp vụ. Người dùng chọn phòng ban đang làm việc ở thanh trên cùng.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/materData/phong-ban.png', 'caption' => 'Màn hình Phòng Ban'])

<h3>Các ô nhập</h3>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/materData/phong-ban-form.png', 'caption' => 'Hộp thoại thêm mới - Phòng Ban'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Công Ty', true, 'Công ty mà phòng ban trực thuộc. Phải khai <a href="#cong-ty">Công Ty</a> trước.'],
    ['Tên Viết Tắt', true, 'Ví dụ: <span class="ug-key">QC1</span>, <span class="ug-key">AD</span>. Không trùng <b>trong cùng một công ty</b>.'],
    ['Tên Phòng Ban', true, 'Tên đầy đủ. Không trùng trong cùng một công ty.'],
    ['Bộ Phận Mua Hàng', false, 'Chọn ' . collect(\App\Support\MaterialClassification::PURCHASING_DEPARTMENTS)->map(fn ($l) => '<b>' . e($l) . '</b>')->implode(' / ') . ' nếu phòng ban này là bộ phận mua hàng: phòng nhận và xử lý phiếu mua hàng các mã chọn bộ phận đó. Phòng <b>Hành Chánh</b> cũng là phòng lập phiếu mua hàng VPP. Để trống với phòng ban thông thường.'],
    ['Giữ kho VPP', false, 'Tick cho phòng giữ kho VPP chính (hiện là <b>HC-Kho VPP</b>): chỉ phòng có cờ này được <b>Nhập VPP</b>, nhận <b>đề nghị cấp phát VPP</b> của các phòng, <b>kiểm tra tồn</b> và xác nhận <b>Hoàn thành</b> phiếu mua hàng VPP do phòng Hành Chánh lập; kho này không ghi sử dụng VPP trực tiếp. Cột <b>Phân Loại</b> của bảng hiện nhãn <span class="badge badge-primary"><i class="fas fa-warehouse mr-1"></i>Kho VPP</span>. Bộ phận mua VPP và phòng giữ kho VPP khai tách nhau nên đổi được độc lập.'],
    ['In nhãn', false, 'Tick cho kho <b>có máy in nhãn</b> (KTBT, QC, PTPT...). Chỉ phòng có cờ này mới thấy nút in nhãn ở mọi module: nhãn nhập Vật Tư / Hoá Chất / VPP (kể cả in nhãn gộp nhiều mã ở Sổ nhập), nhãn cấp phát vật tư, nhãn Cách ly / Loại bỏ - Chờ huỷ; và khi <b>cấp phát vật tư phải quét đúng nhãn</b> mã xuất nhập. Phòng không tick thì không in nhãn và cấp phát vật tư không cần quét mã. Cột <b>Phân Loại</b> hiện nhãn <span class="badge badge-success"><i class="fas fa-qrcode mr-1"></i>In nhãn</span>; bật / tắt được ghi vào lịch sử thay đổi.'],
    ['Phòng ban chung', false, 'Tick khi phòng ban chỉ dùng để gắn tài khoản người dùng: không hiện ở Chuyển Bộ Phận và không tham gia nghiệp vụ kho.'],
]])

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Khoá một phòng ban thì phòng đó không còn được chọn ở các màn hình. Kiểm tra kỹ trước khi khoá phòng đang có tồn kho.</div>
</div>
