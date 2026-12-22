{{--
| Lưu ý cờ "In nhãn" của phòng ban (App\Support\LabelPrint) - dùng ở mọi mục có nút in nhãn.
| Biến vào (tuỳ chọn): $ugLabelFlagScan = true để nói thêm về quét mã khi cấp phát vật tư.
--}}
<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Nút in nhãn chỉ hiện ở phòng đã bật <b>In nhãn</b> tại Dữ Liệu Gốc › Phòng Ban (các kho có máy in nhãn). Phòng chưa bật
        thì không in nhãn{{ !empty($ugLabelFlagScan) ? ' và khi cấp phát vật tư không phải quét mã' : '' }}; mở thẳng trang in sẽ bị báo
        <i>"{{ \App\Support\LabelPrint::MESSAGE }}"</i></div>
</div>
