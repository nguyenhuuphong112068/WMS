{{--
| NHẬP - THANH CÔNG CỤ TRANG IN NHÃN (dùng chung cho nhãn vật tư và nhãn hoá chất)
|
| Gồm ô chọn SỐ LƯỢNG NHÃN, ô chọn MÁY IN ZEBRA và 2 cách in:
|
|  1. "In ra máy Zebra"  (mặc định) - render phần tử nhãn thành ảnh 1-bit bằng
|     html2canvas rồi gửi thẳng lệnh ^GFA tới máy in qua Zebra Browser Print. Không
|     mở hộp thoại in, không header/footer, khổ luôn đúng, tiếng Việt có dấu.
|     Ô Máy in gồm máy in MẠNG (config/label_printers.php, server gửi lệnh tới IP máy in -
|     tablet cũng in được) và máy in cắm USB qua Browser Print, chia 2 nhóm. Nhóm USB luôn
|     hiện, chưa có máy thì ghi lý do (USB_REASON). Thiết bị nhớ máy đã chọn.
|
|  2. "In bằng trình duyệt" - cách cũ: window.print(). Dùng khi máy trạm chưa cài
|     Zebra Browser Print. Nhân bản nhãn ngay trên trang (#labelStack) để xem trước
|     đúng số lượng.
|
| CHẾ ĐỘ IN GỘP ($batch = true - nhãn nhập VT / HC): trang in nhiều mã xuất nhập, mỗi mã
| một khối .lbl-item trong #labelItems (data-id, data-code, data-name, data-copies = số nhãn
| mặc định) chứa đúng 1 .label. Thanh công cụ tự dựng đầu khối (số nhãn riêng, nút bỏ mã),
| ô "Đặt tất cả" và dòng tổng. Màn hình chỉ hiện 1 nhãn mỗi mã; in trình duyệt mới nhân
| bản đủ số nhãn. In Zebra gửi lần lượt từng mã (1 lệnh ^PQ mỗi mã), ghi nhật ký từng mã
| ngay trước khi gửi mã đó; lỗi giữa chừng thì dừng, báo mã nào đã in / chưa in.
| $typeSwitch (tuỳ chọn): [['label' => ..., 'url' => ..., 'active' => bool]] - đổi loại nhãn.
|
| MỖI LẦN IN ĐỀU GHI AUDIT LOG trước khi in (POST $logUrl). Ghi hỏng thì KHÔNG in,
| để nhật ký không bao giờ thiếu so với số nhãn thực in. Bấm Ctrl+P cũng ghi (bắt
| qua beforeprint).
|
| Biến truyền vào:
|   $importId    id phiếu nhập đang in nhãn (chế độ 1 mã)
|   $batch       (tuỳ chọn) true = chế độ in gộp nhiều mã, xem trên
|   $logUrl      route ghi audit log in nhãn (POST)
|   $backUrl     route quay lại màn hình nhập
|   $maxCopies   số nhãn tối đa cho một lần in
|   $lblWidth    chiều rộng nhãn (mm)
|   $lblHeight   chiều cao nhãn (mm)
|   $marginTop   (tuỳ chọn) lề trên của khung trên cuộn tem (mm), mặc định canh giữa
|   $dpi         (tuỳ chọn) độ phân giải đầu in Zebra, mặc định 203
|   $printerNote (tuỳ chọn) câu nhắc thêm về máy in
--}}

@php
    $lblDpi = $dpi ?? 203;
    $lblMediaW = $mediaW ?? $lblWidth;
    $lblMediaH = $mediaH ?? $lblHeight;
    $lblMarginTop = $marginTop ?? ($lblMediaH - $lblHeight) / 2;
    $lblBatch = (bool) ($batch ?? false);

    // Máy in mạng của phòng ban đang chọn - không đưa IP máy in ra trình duyệt
    $lblNetPrinters = [];
    foreach (\App\Support\LabelPrinter::forDepartment((int) (session('user')['selected_department_id'] ?? 0)) as $lblKey => $lblPrinter) {
        $lblNetPrinters[] = [
            'uid' => 'net:' . $lblKey,
            'name' => $lblPrinter['name'] . ' · Mạng',
            'network' => true,
            'dpi' => (int) $lblPrinter['dpi'],
            'statusUrl' => route('labelPrinter.status', $lblKey, false),
            'printUrl' => route('labelPrinter.print', $lblKey, false),
        ];
    }
@endphp

<script src="{{ asset('js/html2canvas.min.js') }}"></script>
<script src="{{ asset('js/zebra-print.js') }}?v={{ filemtime(public_path('js/zebra-print.js')) }}"></script>

<style>
    .toolbar {
        display: flex;
        gap: 10px;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        padding: 14px;
        background: #fff;
        border-bottom: 1px solid #d7dee6;
    }

    .toolbar button,
    .toolbar a {
        border: 0;
        border-radius: 8px;
        padding: 9px 18px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all .2s ease;
    }

    .toolbar .go {
        background: #2E7BC4;
        color: #fff;
    }

    .toolbar .go:hover:not(:disabled) {
        background: #1F5E9E;
        transform: translateY(-1px);
    }

    .toolbar .go:disabled {
        background: #9CC7EE;
        cursor: not-allowed;
        transform: none;
    }

    .toolbar .ghost {
        background: #EAF3FC;
        color: #1F5E9E;
    }

    .toolbar .ghost:hover:not(:disabled) {
        background: #D9E9F9;
    }

    .toolbar .ghost:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    .toolbar .back {
        background: #EAF3FC;
        color: #1F5E9E;
    }

    .toolbar .back:hover {
        background: #D9E9F9;
    }

    .toolbar .note {
        width: 100%;
        margin: 0;
        text-align: center;
        color: #64748B;
        font-size: 12px;
        font-weight: 400;
    }

    /* ---------- Ô chọn số lượng nhãn ---------- */
    .copies {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 10px 4px 14px;
        background: #EAF3FC;
        border-radius: 8px;
    }

    .copies label {
        font-size: 14px;
        font-weight: 600;
        color: #1F5E9E;
        white-space: nowrap;
    }

    .copies .step {
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 8px;
        background: #fff;
        color: #1F5E9E;
        font-size: 17px;
        font-weight: 700;
        line-height: 1;
    }

    .copies .step:hover {
        background: #2E7BC4;
        color: #fff;
        transform: none;
    }

    .copies input {
        width: 68px;
        height: 30px;
        padding: 0 6px;
        border: 1px solid #9CC7EE;
        border-radius: 8px;
        background: #fff;
        color: #2D3748;
        font-size: 14px;
        font-weight: 700;
        text-align: center;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .copies input:focus {
        outline: 0;
        border-color: #2E7BC4;
        box-shadow: 0 0 0 3px rgba(46, 123, 196, .18);
    }

    /* ---------- Ô chọn máy in Zebra ---------- */
    .printer {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 10px 4px 14px;
        background: #EAF3FC;
        border-radius: 8px;
    }

    .printer label {
        font-size: 14px;
        font-weight: 600;
        color: #1F5E9E;
        white-space: nowrap;
    }

    .printer select {
        height: 30px;
        max-width: 260px;
        padding: 0 6px;
        border: 1px solid #9CC7EE;
        border-radius: 8px;
        background: #fff;
        color: #2D3748;
        font-size: 13px;
        font-weight: 600;
    }

    .printer select:focus {
        outline: 0;
        border-color: #2E7BC4;
        box-shadow: 0 0 0 3px rgba(46, 123, 196, .18);
    }

    .printer .rescan {
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 8px;
        background: #fff;
        color: #1F5E9E;
        font-size: 14px;
        line-height: 1;
    }

    .printer .rescan:hover {
        background: #2E7BC4;
        color: #fff;
    }

    .printer .pstate {
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .printer .pstate.ok { color: #15803D; }
    .printer .pstate.bad { color: #B91C1C; }
    .printer .pstate.wait { color: #B45309; }

    /* ---------- Dòng báo kết quả ---------- */
    .toolbar .log-state {
        width: 100%;
        margin: 0;
        text-align: center;
        font-size: 12.5px;
        font-weight: 600;
    }

    .toolbar .log-state.ok { color: #16A34A; }
    .toolbar .log-state.fail { color: #DC2626; }


    /* ---------- Đổi loại nhãn (nhãn lô / nhãn phụ) ---------- */
    .type-switch {
        display: flex;
        padding: 3px;
        background: #EAF3FC;
        border-radius: 8px;
    }

    .toolbar .type-switch a {
        padding: 6px 14px;
        border-radius: 6px;
        color: #1F5E9E;
        background: transparent;
    }

    .toolbar .type-switch a.is-active {
        background: #2E7BC4;
        color: #fff;
    }

    .toolbar .summary {
        font-size: 14px;
        font-weight: 700;
        color: #1F5E9E;
        white-space: nowrap;
    }

    /* ---------- In gộp: mỗi mã xuất nhập một khối ---------- */
    #labelItems {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 16px;
        padding: 18px 12px 30px;
    }

    .lbl-item {
        min-width: 360px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, .10);
        padding: 10px 12px 12px;
        transition: box-shadow .2s ease;
    }

    .lbl-item.is-done { box-shadow: 0 0 0 2px #16A34A, 0 4px 18px rgba(0, 0, 0, .10); }
    .lbl-item.is-failed { box-shadow: 0 0 0 2px #DC2626, 0 4px 18px rgba(0, 0, 0, .10); }

    .lbl-head {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        font-family: "Segoe UI", Arial, sans-serif;
    }

    .lbl-no {
        flex: none;
        min-width: 24px;
        height: 24px;
        padding: 0 6px;
        border-radius: 12px;
        background: #EAF3FC;
        color: #1F5E9E;
        font-size: 12px;
        font-weight: 700;
        line-height: 24px;
        text-align: center;
    }

    /* Tên không quyết định bề rộng khối (width 0 + flex 1): dài thì cắt "…", rê chuột xem đủ */
    .lbl-title {
        flex: 1;
        width: 0;
        min-width: 0;
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }

    .lbl-title b {
        color: #1F5E9E;
        font-size: 13px;
    }

    .lbl-title span {
        color: #64748B;
        font-size: 12px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .lbl-state {
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .lbl-item.is-done .lbl-state { color: #16A34A; }
    .lbl-item.is-failed .lbl-state { color: #DC2626; }

    .lbl-head .copies {
        padding: 3px 6px;
        gap: 4px;
    }

    .lbl-head .copies .step {
        width: 26px;
        height: 26px;
        font-size: 15px;
    }

    .lbl-head .copies input {
        width: 56px;
        height: 26px;
    }

    .lbl-remove {
        flex: none;
        width: 26px;
        height: 26px;
        border: 0;
        border-radius: 8px;
        background: #FDECEC;
        color: #DC2626;
        font-size: 16px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        transition: all .2s ease;
    }

    .lbl-remove:hover { background: #DC2626; color: #fff; }

    @media screen {
        #labelItems .label { margin: 0 auto; }
    }

    /* ---------- Khi in bằng trình duyệt: giấu thanh công cụ, mỗi nhãn một trang ---------- */
    @media print {
        .toolbar {
            display: none !important;
        }

        /* Không khoá chiều cao trang: lề trên của nhãn đẩy body xuống, cao đúng khổ tem là
           tràn thêm một tem trắng khi in 1 nhãn */
        html, body {
            height: auto !important;
        }

        #labelStack .label {
            page-break-after: always;
            break-after: page;
        }

        #labelStack .label:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        /* In gộp: bỏ khung khối + đầu khối, các nhãn nối tiếp, mỗi nhãn một trang */
        #labelItems { display: block; padding: 0; }
        .lbl-item { display: contents; }
        .lbl-head { display: none !important; }

        #labelItems .label {
            page-break-after: always;
            break-after: page;
        }

        #labelItems .lbl-item:last-child .label:last-child {
            page-break-after: auto;
            break-after: auto;
        }
    }
</style>

<div class="toolbar">

    @if (!empty($typeSwitch))
        <div class="type-switch">
            @foreach ($typeSwitch as $lblType)
                <a href="{{ $lblType['url'] }}" class="{{ !empty($lblType['active']) ? 'is-active' : '' }}">{{ $lblType['label'] }}</a>
            @endforeach
        </div>
    @endif

    @if ($lblBatch)
        <div class="copies" id="copiesAllBox">
            <label for="copiesAll">Đặt tất cả</label>
            <input type="number" id="copiesAll" min="1" max="{{ $maxCopies }}" step="1" placeholder="—"
                title="Đặt cùng một số nhãn cho mọi mã xuất nhập, tối đa {{ $maxCopies }} nhãn mỗi mã">
            <button type="button" class="step" id="copiesApply" title="Áp dụng cho mọi mã">&#10003;</button>
        </div>
        <span class="summary" id="lblSummary"></span>
    @else
        <div class="copies">
            <label for="copies">Số lượng nhãn</label>
            <button type="button" class="step" id="copiesMinus" title="Bớt 1 nhãn">&minus;</button>
            <input type="number" id="copies" name="copies" value="1" min="1" max="{{ $maxCopies }}" step="1"
                title="Số nhãn sẽ in, tối đa {{ $maxCopies }} nhãn một lần">
            <button type="button" class="step" id="copiesPlus" title="Thêm 1 nhãn">+</button>
        </div>
    @endif

    <div class="printer">
        <label for="zebraPrinter">Máy in</label>
        <select id="zebraPrinter" title="Máy in mạng hoặc máy in Zebra cắm USB (Browser Print)">
            <option value="">— đang dò —</option>
        </select>
        <button type="button" class="rescan" id="btnRescan" title="Dò lại máy in">&#8635;</button>
        <span class="pstate wait" id="printerState">…</span>
    </div>

    <button type="button" class="go" id="btnPrint">In ra máy Zebra</button>
    <button type="button" class="ghost" id="btnBrowserPrint" title="Mở hộp thoại in của trình duyệt">In bằng trình duyệt</button>
    <a class="back" href="{{ $backUrl }}">Quay lại</a>

    <p class="note">
        Khung nhãn {{ $lblWidth }}x{{ $lblHeight }}mm @ {{ $lblDpi }} dpi.
        @if ($lblMediaW != $lblWidth || $lblMediaH != $lblHeight)
            Cuộn tem {{ $lblMediaW }}x{{ $lblMediaH }}mm, lề trên {{ $lblMarginTop }}mm.
        @endif
        {{ $printerNote ?? '' }}
        <b>In ra máy Zebra</b>: gửi thẳng, không cần chỉnh gì. <b>In bằng trình duyệt</b>: trong hộp thoại
        đặt khổ giấy <b>{{ $lblMediaW }} x {{ $lblMediaH }} mm</b>, lề <b>None</b>, bỏ tick
        <b>Headers and footers</b>. Mỗi lần in đều ghi vào <b>Audit Trail</b>.
    </p>

    <p class="log-state" id="logState"></p>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var MAX = {{ (int) $maxCopies }};
        var BATCH = {{ $lblBatch ? 'true' : 'false' }};
        var LOG_URL = '{{ $logUrl }}';
        var IMPORT_ID = '{{ $importId ?? '' }}';
        var TOKEN = '{{ csrf_token() }}';
        var LBL_W = {{ (float) $lblWidth }};
        var LBL_H = {{ (float) $lblHeight }};
        var MEDIA_W = {{ (float) $lblMediaW }};
        var MEDIA_H = {{ (float) $lblMediaH }};
        var MARGIN_TOP = {{ isset($marginTop) ? (float) $marginTop : 'null' }};   // null = canh giữa tem
        var DPI = {{ (int) $lblDpi }};
        var PRINTER_KEY = 'wms.zebra.printerUid';

        var btnPrint = document.getElementById('btnPrint');
        var btnBrowserPrint = document.getElementById('btnBrowserPrint');
        var btnRescan = document.getElementById('btnRescan');
        var selPrinter = document.getElementById('zebraPrinter');
        var printerState = document.getElementById('printerState');
        var logState = document.getElementById('logState');

        var NETWORK_PRINTERS = @json($lblNetPrinters);
        var zebraDevices = [];
        var usbState = 'ok';         // ok | empty (Browser Print không thấy máy in) | off (không gọi được Browser Print)
        var USB_REASON = {
            off: {
                option: 'Chưa kết nối được Browser Print',
                hint: 'In qua USB: chưa kết nối được Zebra Browser Print trên máy tính này. Cài hoặc mở phần mềm, cho phép trình duyệt truy cập nếu được hỏi, rồi bấm ↻.'
            },
            empty: {
                option: 'Chưa thấy máy in cắm USB',
                hint: 'In qua USB: Browser Print đang chạy nhưng chưa thấy máy in. Kiểm tra nguồn và cáp USB, mở lại Browser Print, rồi bấm ↻.'
            }
        };
        var alreadyLogged = false;   // tránh ghi nhật ký 2 lần khi bấm nút rồi beforeprint lại chạy
        var busy = false;            // đang gửi máy in: khoá các nút

        function clamp(value) {
            var n = parseInt(value, 10);
            if (isNaN(n) || n < 1) n = 1;
            return n > MAX ? MAX : n;
        }

        function say(message, isOk) {
            logState.textContent = message;
            logState.className = 'log-state ' + (isOk ? 'ok' : 'fail');
        }

        /* ================================================================
         * DANH SÁCH VIỆC IN: mỗi việc = 1 mã xuất nhập { id, code, master, copies() }
         *   - chế độ 1 mã: nhãn trong #labelStack + ô Số lượng nhãn trên thanh công cụ
         *   - chế độ in gộp: các khối .lbl-item trong #labelItems
         * ================================================================ */

        var jobs = [];
        var copiesInput = document.getElementById('copies');
        var stack = document.getElementById('labelStack');

        if (!BATCH) {
            // Bản gốc của nhãn (1 cái), giữ lại để nhân ra khi in trình duyệt và để rasterize khi in Zebra
            var single = {
                id: IMPORT_ID,
                code: '',
                master: stack.firstElementChild.cloneNode(true),
                copies: function () { return clamp(copiesInput.value); }
            };
            jobs.push(single);

            var renderSingle = function () {
                var n = single.copies();
                copiesInput.value = n;
                stack.innerHTML = '';
                for (var i = 0; i < n; i++) {
                    stack.appendChild(single.master.cloneNode(true));
                }
            };

            copiesInput.addEventListener('input', function () {
                if (copiesInput.value !== '') renderSingle();
            });
            copiesInput.addEventListener('change', renderSingle);
            document.getElementById('copiesMinus').addEventListener('click', function () {
                copiesInput.value = single.copies() - 1;
                renderSingle();
            });
            document.getElementById('copiesPlus').addEventListener('click', function () {
                copiesInput.value = single.copies() + 1;
                renderSingle();
            });

            renderSingle();
        } else {
            var summary = document.getElementById('lblSummary');
            var copiesAll = document.getElementById('copiesAll');

            var updateSummary = function () {
                var total = jobs.reduce(function (sum, job) { return sum + job.copies(); }, 0);
                summary.textContent = jobs.length + ' mã · ' + total + ' nhãn';
                document.getElementById('copiesAllBox').style.display = jobs.length > 1 ? '' : 'none';
                jobs.forEach(function (job, i) { job.no.textContent = i + 1; });

                if (!jobs.length) {
                    btnPrint.disabled = true;
                    btnBrowserPrint.disabled = true;
                    say('Đã bỏ hết mã xuất nhập, không còn nhãn nào để in.', false);
                }
            };

            var stepButton = function (text, title) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'step';
                b.title = title;
                b.innerHTML = text;
                return b;
            };

            document.querySelectorAll('#labelItems .lbl-item').forEach(function (el) {
                var label = el.querySelector('.label');
                var job = {
                    id: el.getAttribute('data-id'),
                    code: el.getAttribute('data-code') || '',
                    el: el,
                    master: label.cloneNode(true)
                };

                // Đầu khối: STT · mã + tên · số nhãn · bỏ mã
                var head = document.createElement('div');
                head.className = 'lbl-head';

                job.no = document.createElement('span');
                job.no.className = 'lbl-no';

                var title = document.createElement('div');
                title.className = 'lbl-title';
                var code = document.createElement('b');
                code.textContent = job.code;
                var name = document.createElement('span');
                name.textContent = el.getAttribute('data-name') || '';
                name.title = name.textContent;
                title.appendChild(code);
                title.appendChild(name);

                job.state = document.createElement('span');
                job.state.className = 'lbl-state';

                var box = document.createElement('div');
                box.className = 'copies';
                var minus = stepButton('&minus;', 'Bớt 1 nhãn');
                var plus = stepButton('+', 'Thêm 1 nhãn');
                job.input = document.createElement('input');
                job.input.type = 'number';
                job.input.min = 1;
                job.input.max = MAX;
                job.input.step = 1;
                job.input.value = clamp(el.getAttribute('data-copies'));
                job.input.title = 'Số nhãn của mã ' + job.code + ', tối đa ' + MAX + ' nhãn';
                box.appendChild(minus);
                box.appendChild(job.input);
                box.appendChild(plus);

                var remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'lbl-remove';
                remove.title = 'Bỏ mã này khỏi lần in';
                remove.innerHTML = '&times;';

                head.appendChild(job.no);
                head.appendChild(title);
                head.appendChild(job.state);
                head.appendChild(box);
                head.appendChild(remove);
                el.insertBefore(head, el.firstChild);

                // Màn hình chỉ hiện 1 nhãn mỗi mã; in trình duyệt mới nhân đủ số nhãn
                job.stack = document.createElement('div');
                job.stack.className = 'lbl-stack';
                el.insertBefore(job.stack, label);
                job.stack.appendChild(label);

                job.copies = function () { return clamp(job.input.value); };

                job.input.addEventListener('input', function () {
                    if (job.input.value !== '') updateSummary();
                });
                job.input.addEventListener('change', function () {
                    job.input.value = job.copies();
                    updateSummary();
                });
                minus.addEventListener('click', function () {
                    job.input.value = clamp(job.copies() - 1);
                    updateSummary();
                });
                plus.addEventListener('click', function () {
                    job.input.value = clamp(job.copies() + 1);
                    updateSummary();
                });
                remove.addEventListener('click', function () {
                    if (busy) return;
                    jobs.splice(jobs.indexOf(job), 1);
                    el.parentNode.removeChild(el);
                    updateSummary();
                });

                jobs.push(job);
            });

            document.getElementById('copiesApply').addEventListener('click', function () {
                if (copiesAll.value === '') return copiesAll.focus();
                var n = clamp(copiesAll.value);
                copiesAll.value = n;
                jobs.forEach(function (job) { job.input.value = n; });
                updateSummary();
            });
            copiesAll.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') document.getElementById('copiesApply').click();
            });

            updateSummary();
        }

        // In bằng trình duyệt (chế độ gộp): nhân đủ số nhãn từng mã trước khi in, in xong thu lại 1
        function expandForPrint() {
            if (!BATCH) return;
            jobs.forEach(function (job) {
                job.stack.innerHTML = '';
                for (var i = 0, n = job.copies(); i < n; i++) {
                    job.stack.appendChild(job.master.cloneNode(true));
                }
            });
        }

        function collapseAfterPrint() {
            if (!BATCH) return;
            jobs.forEach(function (job) {
                job.stack.innerHTML = '';
                job.stack.appendChild(job.master.cloneNode(true));
            });
        }

        function totalCopies(list) {
            return list.reduce(function (sum, job) { return sum + job.copies(); }, 0);
        }

        function setBusy(value) {
            busy = value;
            btnPrint.disabled = value || !selectedDevice() || !jobs.length;
            btnBrowserPrint.disabled = value || !jobs.length;
        }

        /* ---------------- Ghi audit log ---------------- */

        // Chế độ 1 mã gửi id + copies (khớp mọi trang in cũ), chế độ gộp gửi items[i][id|copies]
        function logPrint(list, beacon) {
            var body = new FormData();
            body.append('_token', TOKEN);

            if (BATCH) {
                list.forEach(function (job, i) {
                    body.append('items[' + i + '][id]', job.id);
                    body.append('items[' + i + '][copies]', job.copies());
                });
            } else {
                body.append('id', IMPORT_ID);
                body.append('copies', list[0].copies());
            }

            if (beacon && navigator.sendBeacon) {
                return Promise.resolve(navigator.sendBeacon(LOG_URL, body));
            }

            return fetch(LOG_URL, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) { return response.ok; });
        }

        /* ---------------- Máy in Zebra ---------------- */

        function setPrinterState(kind, text) {
            printerState.className = 'pstate ' + kind;
            printerState.textContent = text;
        }

        function addOption(parent, value, text) {
            var opt = document.createElement('option');
            opt.value = value;
            opt.textContent = text;
            parent.appendChild(opt);
            return opt;
        }

        function addGroup(label) {
            var group = document.createElement('optgroup');
            group.label = label;
            selPrinter.appendChild(group);
            return group;
        }

        // Máy USB đứng trước: máy trạm đang in USB không tự đổi sang máy in mạng
        function fillPrinters(usb) {
            zebraDevices = usb.concat(NETWORK_PRINTERS);
            selPrinter.innerHTML = '';

            var saved = null;
            try { saved = localStorage.getItem(PRINTER_KEY); } catch (e) {}

            // Máy đã nhớ đang không thấy: bắt chọn lại, không tự chuyển sang máy in ở chỗ khác
            var pick = 0;
            if (saved) pick = zebraDevices.findIndex(function (d) { return d.uid === saved; });

            if (!zebraDevices.length) {
                addOption(selPrinter, '', '— không thấy máy in —');
            } else if (pick < 0) {
                addOption(selPrinter, '', '— chọn máy in —');
            }

            var usbGroup = addGroup('USB - máy tính này');
            if (!usb.length) addOption(usbGroup, '', USB_REASON[usbState].option).disabled = true;

            var netGroup = NETWORK_PRINTERS.length ? addGroup('Máy in mạng') : null;

            zebraDevices.forEach(function (d, i) {
                addOption(d.network ? netGroup : usbGroup, String(i), ZebraPrint.deviceLabel(d));
            });

            selPrinter.value = zebraDevices.length && pick >= 0 ? String(pick) : '';
            if (selPrinter.selectedIndex < 0) selPrinter.selectedIndex = 0;

            btnPrint.disabled = busy || !selectedDevice() || !jobs.length;
        }

        function selectedDevice() {
            var i = parseInt(selPrinter.value, 10);
            return isNaN(i) ? null : zebraDevices[i];
        }

        selPrinter.addEventListener('change', function () {
            var d = selectedDevice();
            try { if (d) localStorage.setItem(PRINTER_KEY, d.uid); } catch (e) {}
            btnPrint.disabled = busy || !d || !jobs.length;
            showPrinterState();
        });

        // Chưa có máy nào in được thì mới báo vì sao thiếu máy USB; đang in thì giữ câu báo của lần in
        function sayUsbReason() {
            if (usbState !== 'ok' && !busy) say(USB_REASON[usbState].hint, false);
        }

        // Chỉ xoá câu báo thiếu máy USB, không xoá câu báo kết quả in
        function clearUsbReason() {
            var text = logState.textContent;
            if (text === USB_REASON.off.hint || text === USB_REASON.empty.hint) say('', true);
        }

        // Máy in mạng: hỏi server trạng thái thật (hết tem, mở nắp, mất mạng...)
        function showPrinterState() {
            var d = selectedDevice();
            clearUsbReason();

            if (!d) {
                setPrinterState('wait', zebraDevices.length ? 'chưa chọn máy in' : 'chưa có máy in');
                return sayUsbReason();
            }
            if (!d.network) return setPrinterState('ok', 'USB');

            setPrinterState('wait', 'đang kiểm tra…');
            ZebraPrint.networkStatus(d).then(function () {
                if (selectedDevice() === d) setPrinterState('ok', 'sẵn sàng');
            }).catch(function (e) {
                if (selectedDevice() !== d) return;
                setPrinterState('bad', e.message);
                sayUsbReason();
            });
        }

        function scanPrinters() {
            setPrinterState('wait', 'đang dò…');
            btnPrint.disabled = true;
            selPrinter.innerHTML = '<option value="">— đang dò —</option>';

            // Không chờ Browser Print quá 3 giây (tablet không có dịch vụ này).
            Promise.race([
                ZebraPrint.listDevices(),
                new Promise(function (resolve, reject) { setTimeout(reject, 3000); })
            ]).then(function (usb) {
                usbState = usb.length ? 'ok' : 'empty';
                return usb;
            }, function () {
                usbState = 'off';
                return [];
            }).then(function (usb) {
                fillPrinters(usb);
                showPrinterState();
            });
        }

        btnRescan.addEventListener('click', scanPrinters);

        /* ---------------- In ra máy Zebra (mặc định) ---------------- */

        function sendToPrinter(job, device) {
            return ZebraPrint.printElement({
                element: job.master,
                device: device,
                widthMm: LBL_W,
                heightMm: LBL_H,
                mediaWidthMm: MEDIA_W,
                mediaHeightMm: MEDIA_H,
                marginTopMm: MARGIN_TOP,
                dpi: device.dpi || DPI,
                copies: job.copies(),
                token: TOKEN
            });
        }

        function markJob(job, kind, text) {
            if (!job.el) return;
            job.el.classList.remove('is-done', 'is-failed');
            if (kind) job.el.classList.add(kind);
            job.state.textContent = text || '';
        }

        // Chế độ 1 mã: ghi nhật ký rồi gửi, như trước
        function printSingle(device) {
            var job = jobs[0];
            var n = job.copies();

            return logPrint(jobs, false).then(function (ok) {
                if (!ok) {
                    say('Chưa ghi được nhật ký in nhãn nên chưa in. Vui lòng thử lại.', false);
                    return;
                }

                say('Đang dựng ảnh nhãn và gửi tới máy in…', true);

                return sendToPrinter(job, device).then(function () {
                    if (device.network) setPrinterState('ok', 'sẵn sàng');
                    say('Đã gửi ' + n + ' nhãn tới "' + ZebraPrint.deviceLabel(device) + '" và ghi Audit Trail.', true);
                }, function (e) {
                    say('Đã ghi nhật ký nhưng gửi máy in lỗi: ' + e.message + '. Thử "In bằng trình duyệt".', false);
                });
            }, function () {
                say('Chưa ghi được nhật ký in nhãn nên chưa in. Vui lòng thử lại.', false);
            });
        }

        // Chế độ gộp: lần lượt từng mã - ghi nhật ký mã đó rồi gửi máy in; lỗi thì dừng lại
        function printBatch(device, list) {
            var total = list.length;
            var done = 0;
            var labels = 0;

            function next(i) {
                if (i >= total) {
                    if (device.network) setPrinterState('ok', 'sẵn sàng');
                    say('Đã gửi ' + total + ' mã · ' + labels + ' nhãn tới "' + ZebraPrint.deviceLabel(device) + '" và ghi Audit Trail.', true);
                    return;
                }

                var job = list[i];
                say('Đang in ' + (i + 1) + '/' + total + ': ' + job.code + ' (' + job.copies() + ' nhãn)…', true);
                markJob(job, null, 'đang in…');

                return logPrint([job], false).then(function (ok) {
                    if (!ok) throw { log: true };

                    return sendToPrinter(job, device).catch(function (e) { throw { log: false, error: e }; });
                }).then(function () {
                    done++;
                    labels += job.copies();
                    markJob(job, 'is-done', 'đã in');
                    return next(i + 1);
                }, function (e) {
                    var left = list.slice(i).map(function (j) { return j.code; }).join(', ');
                    markJob(job, 'is-failed', 'lỗi');

                    say('Đã in ' + done + '/' + total + ' mã. Dừng ở mã ' + job.code + ': '
                        + (e && e.log ? 'chưa ghi được nhật ký nên chưa in' : 'đã ghi nhật ký nhưng gửi máy in lỗi - ' + ((e && e.error && e.error.message) || 'không rõ lỗi'))
                        + '. Chưa in: ' + left + '. Bấm in lại để in tiếp các mã chưa in.', false);
                });
            }

            return next(0);
        }

        btnPrint.addEventListener('click', function () {
            var device = selectedDevice();
            if (!device) {
                say('Chưa chọn được máy in Zebra. Bấm nút dò lại hoặc kiểm tra Browser Print.', false);
                return;
            }
            if (!jobs.length) return;

            var list = jobs;

            // In gộp bị dừng giữa chừng: mặc định chỉ in tiếp các mã chưa in
            if (BATCH) {
                var pending = jobs.filter(function (job) { return !job.el.classList.contains('is-done'); });

                if (pending.length && pending.length < jobs.length) {
                    list = confirm((jobs.length - pending.length) + ' mã đã in xong ở lần trước.\n\nOK: chỉ in ' + pending.length
                        + ' mã còn lại.\nCancel: in lại tất cả ' + jobs.length + ' mã.') ? pending : jobs;
                }
                list.forEach(function (job) { markJob(job, null, ''); });
            }

            setBusy(true);
            say(device.network ? 'Đang kiểm tra máy in…' : 'Đang ghi nhật ký in nhãn…', true);

            // Máy in mạng đang lỗi thì dừng trước khi ghi nhật ký
            (device.network ? ZebraPrint.networkStatus(device) : Promise.resolve()).then(function () {
                return BATCH ? printBatch(device, list) : printSingle(device);
            }, function (e) {
                setPrinterState('bad', e.message);
                say('Chưa in: ' + e.message + '.', false);
            }).catch(function () {
                say('Chưa ghi được nhật ký in nhãn nên chưa in. Vui lòng thử lại.', false);
            }).then(function () {
                setBusy(false);
            });
        });

        /* ---------------- In bằng trình duyệt (dự phòng) ---------------- */

        btnBrowserPrint.addEventListener('click', function () {
            if (!jobs.length) return;

            var n = totalCopies(jobs);
            setBusy(true);
            say('Đang ghi nhật ký in nhãn…', true);

            logPrint(jobs, false).then(function (ok) {
                setBusy(false);

                if (!ok) {
                    say('Chưa ghi được nhật ký in nhãn nên chưa in. Vui lòng thử lại.', false);
                    return;
                }

                say('Đã ghi nhật ký in ' + n + ' nhãn vào Audit Trail.', true);
                alreadyLogged = true;
                window.print();
            }).catch(function () {
                setBusy(false);
                say('Chưa ghi được nhật ký in nhãn nên chưa in. Vui lòng thử lại.', false);
            });
        });

        // In bằng Ctrl+P / menu trình duyệt: vẫn phải có nhật ký
        window.addEventListener('beforeprint', function () {
            expandForPrint();
            if (alreadyLogged || !jobs.length) return;
            alreadyLogged = true;
            logPrint(jobs, true);
            say('Đã ghi nhật ký in ' + totalCopies(jobs) + ' nhãn vào Audit Trail.', true);
        });

        window.addEventListener('afterprint', function () {
            alreadyLogged = false;
            collapseAfterPrint();
        });

        scanPrinters();
    });
</script>
