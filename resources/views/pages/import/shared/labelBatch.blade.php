{{--
| NHẬP - IN NHÃN GỘP NHIỀU MÃ XUẤT NHẬP (Sổ nhập vật tư / Sổ nhập hoá chất)
|
| Ô tick .lbl-pick (value = id phiếu nhập) nằm ở cột STT của từng dòng, ô .lbl-pick-all ở
| tiêu đề cột STT chọn / bỏ mọi dòng đang hiện. Nút in mở trang in nhãn ở tab mới với
| ?ids=1,2,3 (giữ thứ tự chọn). Trang in tự đặt số nhãn mặc định từng mã, người dùng chỉnh lại.
|
| Biến vào:
|   $lbTable    id bảng chứa các ô tick (mặc định mdTable)
|   $lbButtons  [['label' => 'In nhãn', 'icon' => 'fas fa-qrcode', 'url' => route(...)], ...]
| Chỉ include khi phòng bật In nhãn (LabelPrint::enabled()) và người dùng có quyền in nhãn.
--}}

@php
    $lbTable = $lbTable ?? 'mdTable';
    $lbMax = \App\Support\LabelPrint::MAX_BATCH;
@endphp

<style>
    .lbl-batch-bar {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        margin: 0 0 10px;
    }

    .lbl-batch-bar .btn {
        border-radius: var(--border-radius-md, 8px);
        font-weight: 600;
        transition: all .2s ease;
    }

    .lbl-batch-bar .btn-lbl-batch:not(:disabled):hover {
        transform: translateY(-1px);
    }

    .lbl-batch-count {
        display: inline-block;
        min-width: 20px;
        margin-left: 4px;
        padding: 0 6px;
        border-radius: 10px;
        background: var(--primary-soft, #EAF3FC);
        color: var(--primary-dark, #1F5E9E);
        font-size: 12px;
        line-height: 18px;
        text-align: center;
    }

    .lbl-pick,
    .lbl-pick-all {
        width: 15px;
        height: 15px;
        cursor: pointer;
        accent-color: var(--primary, #2E7BC4);
        vertical-align: middle;
    }

    .lbl-pick-cell {
        display: block;
        margin-bottom: 2px;
    }
</style>

<div class="lbl-batch-bar" data-table="{{ $lbTable }}" data-max="{{ $lbMax }}">
    <button type="button" class="btn btn-sm btn-light btn-lbl-clear" style="display: none"
        title="Bỏ chọn mọi mã xuất nhập đã tick">
        <i class="fas fa-times mr-1"></i> Bỏ chọn
    </button>
    @foreach ($lbButtons as $lbButton)
        <button type="button" class="btn btn-sm btn-outline-primary btn-lbl-batch" disabled
            data-url="{{ $lbButton['url'] }}"
            title="Tick ô ở cột STT để chọn các mã xuất nhập, in cùng một lần (tối đa {{ $lbMax }} mã)">
            <i class="{{ $lbButton['icon'] ?? 'fas fa-qrcode' }} mr-1"></i> {{ $lbButton['label'] }}
            <span class="lbl-batch-count">0</span>
        </button>
    @endforeach
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var bar = document.querySelector('.lbl-batch-bar[data-table="{{ $lbTable }}"]');
        if (!bar) return;

        var tableId = bar.getAttribute('data-table');
        var max = parseInt(bar.getAttribute('data-max'), 10) || 100;
        var picked = [];   // id theo thứ tự tick

        function table() { return document.getElementById(tableId); }

        function refresh() {
            bar.querySelectorAll('.lbl-batch-count').forEach(function (c) { c.textContent = picked.length; });
            bar.querySelectorAll('.btn-lbl-batch').forEach(function (b) { b.disabled = !picked.length; });
            bar.querySelector('.btn-lbl-clear').style.display = picked.length ? '' : 'none';

            var t = table();
            if (!t) return;
            var boxes = t.querySelectorAll('tbody .lbl-pick');
            var all = t.querySelector('.lbl-pick-all');
            if (all) {
                var on = Array.prototype.filter.call(boxes, function (b) { return b.checked; }).length;
                all.checked = boxes.length > 0 && on === boxes.length;
                all.indeterminate = on > 0 && on < boxes.length;
            }
        }

        function pick(box) {
            var id = box.value;
            var i = picked.indexOf(id);
            if (box.checked && i < 0) picked.push(id);
            if (!box.checked && i >= 0) picked.splice(i, 1);
        }

        // Ô tick nằm trong tiêu đề / dòng bảng DataTables: không để cú bấm làm sắp xếp hay mở dòng
        document.addEventListener('click', function (e) {
            if (e.target.classList && (e.target.classList.contains('lbl-pick') || e.target.classList.contains('lbl-pick-all'))) {
                e.stopPropagation();
            }
        }, true);

        document.addEventListener('change', function (e) {
            var t = table();
            if (!t || !t.contains(e.target)) return;

            if (e.target.classList.contains('lbl-pick-all')) {
                t.querySelectorAll('tbody .lbl-pick').forEach(function (b) {
                    b.checked = e.target.checked;
                    pick(b);
                });
                refresh();
            } else if (e.target.classList.contains('lbl-pick')) {
                pick(e.target);
                refresh();
            }
        });

        bar.querySelector('.btn-lbl-clear').addEventListener('click', function () {
            picked = [];
            var t = table();
            if (t) t.querySelectorAll('.lbl-pick, .lbl-pick-all').forEach(function (b) { b.checked = false; b.indeterminate = false; });
            refresh();
        });

        bar.querySelectorAll('.btn-lbl-batch').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!picked.length) return;

                if (picked.length > max) {
                    var msg = 'Mỗi lần in tối đa ' + max + ' mã xuất nhập. Đang chọn ' + picked.length + ' mã, vui lòng bỏ bớt.';
                    if (window.Swal) Swal.fire({ icon: 'warning', text: msg }); else alert(msg);
                    return;
                }

                var url = button.getAttribute('data-url');
                window.open(url + (url.indexOf('?') < 0 ? '?' : '&') + 'ids=' + picked.join(','), '_blank');
            });
        });

        refresh();
    });
</script>
