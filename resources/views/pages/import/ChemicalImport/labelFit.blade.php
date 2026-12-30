{{--
| THU NHỎ CHỮ CHO VỪA Ô - dùng chung nhãn lô + nhãn phụ hoá chất.
|
| Ô có data-fit: phần tử con đầu tiên tràn ô thì giảm dần cỡ chữ (tối thiểu ~1mm). Đặt ngay sau
| #labelItems để chạy trước DOMContentLoaded, thanh công cụ nhân bản / chụp in Zebra đúng cỡ
| chữ đã thu nhỏ.
--}}
<script>
    (function () {
        var MIN_PX = 3.8;

        document.querySelectorAll('#labelItems [data-fit]').forEach(function (cell) {
            var text = cell.firstElementChild;
            var style = getComputedStyle(cell);
            var px = function (prop) { return parseFloat(style[prop]) || 0; };
            var box = cell.getBoundingClientRect();
            // Đo số lẻ và chừa 1px: làm tròn sẽ tưởng dòng chữ đầy ngang ô là tràn rồi ép về 1 dòng
            var maxW = box.width - px('paddingLeft') - px('paddingRight') - px('borderLeftWidth') - px('borderRightWidth') + 1;
            var maxH = box.height - px('paddingTop') - px('paddingBottom') - px('borderTopWidth') - px('borderBottomWidth') + 1;
            var size = parseFloat(getComputedStyle(text).fontSize);
            var over = function () {
                var t = text.getBoundingClientRect();
                return t.width > maxW || t.height > maxH || text.scrollWidth > Math.ceil(maxW);
            };

            while (size > MIN_PX && over()) {
                size -= 0.3;
                text.style.fontSize = size + 'px';
            }
        });
    })();
</script>
