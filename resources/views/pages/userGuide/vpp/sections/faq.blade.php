<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 38%">Hiện tượng</th>
                <th>Nguyên nhân và cách xử lý</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Không tìm thấy VPP khi nhập kho hoặc sử dụng</td>
                <td style="font-weight: 400">Mã chưa khai ở <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a> hoặc
                    đã khoá (cột Sử Dụng ở <a href="#vat-tu-cua-phong">VPP Của Phòng</a> hiện Đã khoá). Khi sử dụng: lô
                    chưa kiểm tra Đạt, đã hết hạn hoặc đã hết tồn.</td>
            </tr>
            <tr>
                <td>Đã nhập mà tồn không tăng</td>
                <td style="font-weight: 400">Lô còn <b>Chờ kiểm tra</b>. Vào tab <a href="#cho-kiem-tra">Chờ kiểm tra</a> và xác nhận Đạt.</td>
            </tr>
            <tr>
                <td>"Bạn không có quyền điều chỉnh mã xuất nhập / số lượng cấp phát" (cấp phát liên phòng ban)</td>
                <td style="font-weight: 400">Phải cấp đúng lô và số hệ thống đề xuất. Tải lại trang để lấy đề xuất mới nhất, hoặc
                    xin cấp quyền điều chỉnh.</td>
            </tr>
            <tr>
                <td>"Mã xuất nhập ... đã hết hạn, không sử dụng được" / "... không được cấp phát"</td>
                <td style="font-weight: 400">Chọn lô khác còn hạn; lô hết hạn đưa vào <a href="#cach-ly">Cách ly</a>.</td>
            </tr>
            <tr>
                <td>"Mã xuất nhập ... chỉ còn cho phép dùng tối đa X" / "... còn hứa được X. Được cấp vượt tối đa 5%"</td>
                <td style="font-weight: 400">Lô không đủ hàng, hoặc một phần đang giữ cho cách ly hay phiếu khác. Dùng / cấp phần
                    còn lại từ lô khác.</td>
            </tr>
            <tr>
                <td>"Bước ... do người khác ký, bạn không ký thay được" (đề nghị liên phòng ban / VPP đến HC)</td>
                <td style="font-weight: 400">Đề nghị liên phòng ban ký 2 bước cố định: <b>Quản Lý Bộ Phận</b> phòng đề nghị rồi
                    <b>Quản Lý Bộ Phận</b> phòng cấp phát. Chỉ tài khoản có vai trò đó ở đúng phòng mới ký được.</td>
            </tr>
            <tr>
                <td>Không sửa được đề nghị liên phòng ban</td>
                <td style="font-weight: 400">Chỉ sửa được đề nghị đang <b>Lưu tạm</b> (kể cả phiếu bị từ chối ký quay về Lưu tạm).</td>
            </tr>
            <tr>
                <td>Không thêm được VPP vào đề nghị VPP</td>
                <td style="font-weight: 400">VPP chưa có trong danh mục (hoặc đã khoá). Khai ở
                    <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a>, hoặc báo phòng Hành Chính lập <a href="#du-tru">phiếu mua hàng</a>.</td>
            </tr>
            <tr>
                <td>"VPP đã có trong phiếu" / "Mỗi mã VPP chỉ được một dòng trong phiếu đề nghị - vui lòng gộp số lượng vào một dòng."</td>
                <td style="font-weight: 400">Đề nghị VPP đến HC và đề nghị liên phòng ban: mỗi mã VPP chỉ một dòng. Chọn trùng thì ô trở về
                    lựa chọn cũ - sửa số lượng ở dòng đã có.</td>
            </tr>
            <tr>
                <td>"Đề nghị nháp được chọn không còn ở trạng thái Lưu tạm, vui lòng chọn lại."</td>
                <td style="font-weight: 400">Trong lúc bạn chọn, phiếu nháp đó đã được gửi hoặc huỷ. Chọn phiếu nháp khác hoặc
                    <b>Tạo đề nghị mới</b>.</td>
            </tr>
            <tr>
                <td>Không thấy tab "Sử Dụng VPP" / "Theo dõi mua hàng" như trước</td>
                <td style="font-weight: 400">Hai tab này đã bỏ. Ghi sử dụng bằng nút <a href="#su-dung-vpp">Sử dụng VPP</a> trên tab Sổ sử
                    dụng VPP; Hoàn thành / Huỷ mặt hàng mua làm trên <a href="#theo-doi-du-tru">chi tiết phiếu mua hàng</a>.</td>
            </tr>
            <tr>
                <td>Nút Lập phiếu mua hàng bị khoá / "Chỉ phòng Hành Chính (bộ phận mua hàng VPP) lập được phiếu mua hàng VPP!"</td>
                <td style="font-weight: 400">Mua hàng VPP chỉ phòng Hành Chính lập; HC-Kho VPP chỉ kiểm tra tồn và xác nhận hoàn thành.
                    Phòng khác cần VPP thì gửi <a href="#de-nghi-vpp">Đề nghị VPP đến HC</a>.</td>
            </tr>
            <tr>
                <td>Không thấy nút Trình ký / "... chưa được HC-Kho VPP kiểm tra tồn kho"</td>
                <td style="font-weight: 400">Phiếu phải <a href="#du-tru">Gửi kho kiểm tra</a> và được HC-Kho VPP bấm <b>Đã kiểm tra</b>
                    trước. Sửa VPP sau khi kho đã kiểm tra thì phải gửi kho kiểm tra lại.</td>
            </tr>
            <tr>
                <td>Không thấy tab "Danh sách VPP cần mua hàng"</td>
                <td style="font-weight: 400">Tab đã được thay bằng <a href="#can-du-tru">Tổng hợp đề nghị</a>, chỉ hiện ở phòng Hành Chính.
                    Tab con Tổng hợp đề nghị ở Sử Dụng VPP của kho cũng đã chuyển sang đây.</td>
            </tr>
            <tr>
                <td>Nút + Nhập VPP bị khoá / "Chỉ phòng giữ kho VPP được nhập VPP!"</td>
                <td style="font-weight: 400">Chỉ phòng có cờ <b>Giữ kho VPP</b> (Dữ Liệu Gốc › Phòng Ban) tạo phiếu nhập VPP. Phòng
                    khác nhận VPP qua đề nghị cấp phát; lô nhận chuyển vẫn kiểm tra và xem ở Nhập VPP như thường.</td>
            </tr>
            <tr>
                <td>Nút Sử dụng VPP bị khoá / "Kho VPP chính không sử dụng VPP trực tiếp..."</td>
                <td style="font-weight: 400">Kho VPP chỉ nhập và cấp phát. Chuyển sang phòng sử dụng (ví dụ phòng Hành Chính) và
                    <a href="#de-nghi-vpp">đề nghị cấp phát VPP đến kho</a>.</td>
            </tr>
            <tr>
                <td>Nút Gửi đề nghị bị khoá / "Chỉ gửi đề nghị cấp phát VPP đến HC từ ngày 20 đến ngày 25 hàng tháng..."</td>
                <td style="font-weight: 400">Đề nghị gửi kho VPP chỉ gửi trong kỳ ngày 20 - 25. Bấm <b>Lưu tạm</b> rồi gửi khi tới kỳ;
                    cần gấp thì nhờ người có quyền <b>Gửi Đề Nghị VPP Đột Xuất</b>. Nếu báo "Đề nghị ... đã được Lưu tạm" thì phiếu
                    vẫn còn, chỉ chưa gửi.</td>
            </tr>
            <tr>
                <td>"Còn N dòng chưa đếm, phải đếm đủ mới chốt được phiếu kiểm kê"</td>
                <td style="font-weight: 400">Nhập Thực Tế Đếm cho mọi dòng, kể cả dòng bằng 0.</td>
            </tr>
            <tr>
                <td>Không thấy tab cần dùng</td>
                <td style="font-weight: 400">Mỗi tab có quyền xem riêng. Xem mục <a href="#phan-quyen">Quyền Truy Cập</a>.</td>
            </tr>
        </tbody>
    </table>
</div>
