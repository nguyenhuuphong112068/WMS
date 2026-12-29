<p>So sánh trong một khoảng thời gian <b>mỗi bộ phận đã đề nghị và sử dụng những VPP nào, bao nhiêu</b>, trên <b>một bảng chung</b>
    cho tất cả bộ phận. Màn hình chỉ để xem; phạm vi là các bộ phận <b>cùng công ty</b> với phòng đang chọn.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/thong-ke.png', 'caption' => 'Màn hình Thống Kê › VPP - tab Đề nghị liên phòng ban'])

<h3>Bộ lọc</h3>
<ul>
    <li><b>Từ ngày</b> - <b>Đến ngày</b>: mặc định là tháng hiện tại. Các nút mốc nhanh
        @foreach (\App\Support\StatisticPeriod::presets() as $ugPreset){{ $loop->first ? '' : ', ' }}<span class="ug-chip">{{ $ugPreset['label'] }}</span>@endforeach
        điền sẵn hai ô ngày và lọc luôn.</li>
    <li><b>Bộ phận</b>: chọn một bộ phận để xem riêng; để <i>Tất cả bộ phận</i> là xem mọi bộ phận. Bấm
        <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-filter mr-1"></i> Lọc</span>.</li>
</ul>

<h3>Hai tab</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 210px">Tab</th>
                <th>Số liệu</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><i class="fas fa-exchange-alt mr-1"></i> Đề nghị liên phòng ban</td>
                <td style="font-weight: 400">Các dòng VPP của đề nghị bộ phận đã <b>gửi đi</b> (đến HC-Kho VPP và đến phòng ban khác), tính theo
                    ngày gửi phiếu. Mỗi bộ phận có 2 cột <b>SL ĐN</b> (số lượng đề nghị) và <b>SL Nhận</b> (số lượng bộ phận đã nhận).
                    Phiếu <i>Lưu tạm</i>, <i>Chờ ký</i> hoặc <i>Đã huỷ</i> chưa tới phòng nhận nên không tính.</td>
            </tr>
            <tr>
                <td><i class="fas fa-book mr-1"></i> Sử dụng</td>
                <td style="font-weight: 400">Các lần ghi <a href="#su-dung-vpp">Sử dụng VPP</a> (trừ tồn ngay) trong kỳ. Mỗi bộ phận một cột
                    <b>SL Sử Dụng</b>.</td>
            </tr>
        </tbody>
    </table>
</div>

<p class="mb-0">Bảng có các cột cố định <b>STT</b>, <b>VPP</b>, <b>ĐVT</b>, rồi mỗi bộ phận một cụm cột (tên viết tắt, rê chuột để xem tên đầy
    đủ, xếp theo tên viết tắt, chỉ bộ phận có số liệu), cột cuối là <b>Tổng</b> theo từng mặt hàng. Số trên mỗi tab là số mặt hàng có
    số liệu trong kỳ.</p>
