@extends ('layout.master')

{{--
|--------------------------------------------------------------------------
| DỰ TRÙ - CHI TIẾT MỘT PHIẾU DỰ TRÙ VPP
|--------------------------------------------------------------------------
| Cùng bố cục với chi tiết dự trù hoá chất / chất chuẩn. VPP không có "nhóm chuẩn"
| nên bỏ cột đó. Duyệt xong phiếu tự đánh dấu đã tiếp nhận.
| Phiếu VPP chỉ mua cho 1 tháng (tháng của phiếu) nên không hiện tháng; số lượng sửa ngay trên
| dòng (ô .est-qty-input gửi ngầm): Hành Chính -> updateItemAmount, HC-Kho VPP đang kiểm tra -> storeAdjust
| (giữ số Hành Chính lập, hiện gạch ngang). Đã bỏ nút Sửa / Sửa SL + 2 modal sửa 17/12/2026.
|
| Biến vào: $list, $items, $histories, $categories, $units, $canEditItems,
|           $backRoute, $estRoute, $appStatuses, $signSteps, $receptionStatuses
--}}

@php
    $estIcon = 'fas fa-clipboard-check';
    $estNum = fn($value) => rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.');
@endphp

@section('mainContent')
    @include('pages.estimate.shared.assets')

    <style>
        .est-item-files {
            margin-top: 6px;
        }

        .est-item-file {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            max-width: 100%;
        }

        .est-item-file a {
            color: var(--primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* VPP có file đính kèm: nhãn cam nổi bật kèm số file */
        .est-file-count {
            display: inline-block;
            margin-bottom: 4px;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            background: #FEF3C7;
            color: #B45309;
            border: 1px solid #FCD34D;
        }

        .est-item-files:has(.est-file-count) .est-item-file {
            background: #FFFBEB;
            border-radius: 6px;
            padding: 1px 6px;
            margin-bottom: 2px;
        }

        .est-item-files:has(.est-file-count) .est-item-file a {
            color: #B45309;
            font-weight: 600;
        }

        .est-item-attach {
            font-size: 0.72rem;
            padding: 1px 8px;
            cursor: pointer;
            transition: all .2s;
        }

        .sgr-version {
            display: inline-block;
            background: #EDE9FE;
            color: #5B21B6;
            border: 1px solid #C4B5FD;
            border-radius: 999px;
            padding: 1px 9px;
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
        }
    </style>

    <div class="content-wrapper">
        <div class="md-page">

            @if ($list->app_status === 'rejected' && $list->reject_reason)
                <div class="est-reject-note">
                    <i class="fas fa-triangle-exclamation mr-1"></i>
                    <b>Bị từ chối ở bước {{ $list->reject_step }}</b>
                    bởi {{ $list->rejected_by ?: 'NA' }}
                    {{ $list->rejected_at ? '(' . \Carbon\Carbon::parse($list->rejected_at)->format('d/m/Y H:i') . ')' : '' }}:
                    {{ $list->reject_reason }}
                </div>
            @endif

            @if ($list->store_check_status && in_array($list->app_status, ['draft', 'rejected']))
                <div class="est-store-check {{ $list->store_check_status === 'checked' ? 'is-checked' : '' }}">
                    <i class="fas fa-warehouse mr-1"></i>
                    <b>{{ $storeCheckLabels[$list->store_check_status] ?? $list->store_check_status }}</b>
                    @if ($list->store_check_status === 'checked')
                        - {{ $list->store_checked_by ?: 'NA' }}
                        {{ $list->store_checked_at ? '(' . \Carbon\Carbon::parse($list->store_checked_at)->format('d/m/Y H:i') . ')' : '' }}
                    @else
                        - gửi {{ $storeName ?: 'kho VPP' }} bởi {{ $list->store_check_sent_by ?: 'NA' }}
                        {{ $list->store_check_sent_at ? '(' . \Carbon\Carbon::parse($list->store_check_sent_at)->format('d/m/Y H:i') . ')' : '' }}
                    @endif
                </div>
            @endif

            <div class="card md-card">
                <div class="card-body">

                    {{-- Nút là con trực tiếp của .md-toolbar để layout gom chung một hàng với
                         ô Hiển thị / Tìm kiếm của DataTables (.md-tablebar - layout/master.blade.php) --}}
                    <div class="md-toolbar">
                        <a href="{{ $backRoute }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Quay lại danh sách
                        </a>

                        @if ($canEditItems && user_can('estimate_vpp_update'))
                            <button type="button" class="btn btn-primary btn-est-item-create">
                                <i class="fas fa-plus mr-1"></i> Thêm VPP
                            </button>
                        @endif

                        {{-- Hành Chính: gửi HC-Kho VPP kiểm tra tồn -> kho xác nhận -> trình ký --}}
                        @if (($canSendStoreCheck ?? false) && user_can('estimate_vpp_update'))
                            <form class="form-md-confirm d-inline" action="{{ route($estRoute . 'sendStoreCheck') }}" method="POST"
                                data-title="Gửi kho kiểm tra phiếu {{ $list->code }}?"
                                data-text="{{ $storeName ?: 'Kho VPP' }} sẽ kiểm tra, sửa số lượng theo tồn kho. Trong lúc chờ kho, phiếu không sửa được.">
                                @csrf
                                <input type="hidden" name="id" value="{{ $list->id }}">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-warehouse mr-1"></i> Gửi kho kiểm tra
                                </button>
                            </form>
                        @endif
                        @if (($canSubmit ?? false) && user_can('estimate_vpp_update'))
                            <button type="button" class="btn btn-success btn-est-submit" data-id="{{ $list->id }}" data-code="{{ $list->code }}">
                                <i class="fas fa-paper-plane mr-1"></i> Trình ký
                            </button>
                        @endif

                        {{-- HC-Kho VPP: sửa số lượng từng VPP ngay trên ô số lượng rồi xác nhận đã kiểm tra --}}
                        @if ($canStoreCheck ?? false)
                            <form class="form-md-confirm d-inline" data-require-password="1" action="{{ route($estRoute . 'storeCheckConfirm') }}" method="POST"
                                data-title="Xác nhận đã kiểm tra tồn phiếu {{ $list->code }}?"
                                data-text="Số lượng trên phiếu là số cần mua sau khi đối chiếu tồn kho. Phòng Hành Chính sẽ trình ký được.">
                                @csrf
                                <input type="hidden" name="id" value="{{ $list->id }}">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-clipboard-check mr-1"></i> Đã kiểm tra
                                </button>
                            </form>
                        @endif

                        <button type="button" class="btn btn-info btn-est-history"
                            data-url="{{ route($estRoute . 'history', ['id' => $list->id]) }}"
                            data-title="Phiếu {{ $list->code }}">
                            <i class="fas fa-route mr-1"></i> Theo dõi trình ký
                        </button>
                        {{-- Phòng Hành Chánh (bộ phận mua hàng VPP, cũng là phòng lập phiếu): tiếp nhận phiếu vừa duyệt --}}
                        @if ($purchaserView ?? false)
                            @include('pages.estimate.shared.receptionAction')
                        @endif

                        {{-- Người ký được bước đang chờ: Đồng ý / Từ chối ngay trên trang chi tiết (đã bỏ khỏi dòng danh sách) --}}
                        @if ($list->app_status === 'pending_sign' && $canSignCurrent && $pendingSign && user_can('estimate_vpp_sign'))
                            @php $estIsLast = (int) $pendingSign->step_no >= (int) $list->sign_step_count; @endphp
                            <form class="form-md-confirm d-inline" data-require-password="1" action="{{ route($estRoute . 'signStep') }}"
                                method="POST" data-title="Ký duyệt bước {{ $pendingSign->step_no }}/{{ $list->sign_step_count }} phiếu {{ $list->code }}?"
                                data-text="{{ $estIsLast ? 'Phiếu sẽ được phê duyệt và chuyển bộ phận mua hàng tiếp nhận.' : 'Phiếu sẽ chuyển tới người ký bước ' . ($pendingSign->step_no + 1) . '.' }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $list->id }}">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-{{ $estIsLast ? 'stamp' : 'signature' }} mr-1"></i> Đồng ý
                                </button>
                            </form>
                            <button type="button" class="btn btn-outline-danger btn-est-reject" data-id="{{ $list->id }}" data-code="{{ $list->code }}">
                                <i class="fas fa-times mr-1"></i> Từ chối
                            </button>
                        @endif
                    </div>

                    <div class="table-responsive est-detail-table">
                        <table id="mdTable" class="table table-bordered table-hover w-100">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 55px">STT</th>
                                    <th style="width: 95px">Mã VPP</th>
                                    <th>VPP</th>
                                    <th class="text-right" style="width: 150px">Số Lượng</th>
                                    <th style="width: 100px">Đơn Vị</th>
                                    <th class="text-right" style="width: 110px" title="Tồn khả dụng của {{ $storeName ?: 'kho VPP' }}: lô còn hạn, trừ phần đang giữ">Tồn Kho</th>
                                    <th style="width: 190px">Người Tạo</th>
                                    <th class="text-center" style="width: 130px">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td class="font-weight-bold text-nowrap">{{ $item->vpp_code ?: '—' }}</td>
                                        <td>
                                            <div class="font-weight-bold">{{ $item->display_name ?: '—' }}</div>
                                            @unless ($item->category_id)
                                                <span class="est-outside">Ngoài danh mục</span>
                                            @endunless
                                            {{-- Căn cứ số lượng khi lập từ tổng hợp đề nghị (còn phải cấp từng phòng, tồn, tồn tối thiểu) --}}
                                            @if ($item->purpose)
                                                <div class="md-sub est-basis" title="{{ $item->purpose }}">{{ $item->purpose }}</div>
                                            @endif

                                            {{-- File đính kèm cũ (nếu có) - đã bỏ nút Đính kèm 15/12, chỉ còn xem / xoá file đã có --}}
                                            <div class="est-item-files">
                                                @if ($item->files->count())
                                                    <span class="est-file-count" title="VPP này có {{ $item->files->count() }} file đính kèm">
                                                        <i class="fas fa-paperclip mr-1"></i>{{ $item->files->count() }} file đính kèm
                                                    </span>
                                                @endif
                                                @foreach ($item->files as $itemFile)
                                                    <div class="est-item-file">
                                                        <a href="{{ route($estRoute . 'downloadAttachment', ['id' => $itemFile->id]) }}" target="_blank"
                                                            title="{{ $itemFile->file_name }} · {{ $itemFile->created_by }}">
                                                            <i class="fas fa-paperclip mr-1"></i>{{ $itemFile->file_name }}
                                                        </a>
                                                        @if ($canEditItems && user_can('estimate_vpp_update'))
                                                            <form action="{{ route($estRoute . 'deleteAttachment') }}" method="POST"
                                                                class="d-inline form-md-confirm" data-title="Xoá file đính kèm?"
                                                                data-text="{{ $itemFile->file_name }}">
                                                                @csrf
                                                                <input type="hidden" name="id" value="{{ $itemFile->id }}">
                                                                <button type="submit" class="btn btn-link btn-sm p-0 text-danger" title="Xoá file">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @endforeach

                                            </div>
                                        </td>
                                        {{-- Phiếu mua 1 tháng: 1 số lượng / VPP (phiếu cũ nhiều dòng tháng thì cộng lại, sửa sẽ gộp về 1 dòng) --}}
                                        @php
                                            $estQty = (float) $item->amounts->sum('amount');
                                            $estProposed = $item->amounts->whereNotNull('proposed_amount')->count()
                                                ? (float) $item->amounts->sum(fn($amount) => $amount->proposed_amount ?? $amount->amount)
                                                : null;
                                            $estUnit = $item->amounts->first();
                                            $estPlain = fn($value) => rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
                                            // Hành Chính sửa khi phiếu Nháp / Bị từ chối; HC-Kho VPP sửa khi phiếu chờ kho kiểm tra
                                            $estQtyMode = $canEditItems && user_can('estimate_vpp_update') ? 'hc' : (($canStoreCheck ?? false) && $estUnit ? 'store' : null);
                                        @endphp
                                        <td class="text-right" data-order="{{ $estQty }}">
                                            <div class="est-qty-line">
                                                {{-- Kho đã sửa số lượng: gạch số Hành Chính lập --}}
                                                @if ($estProposed !== null && abs($estProposed - $estQty) >= 0.00005)
                                                    <s class="est-qty-proposed" title="Hành Chính lập {{ $estNum($estProposed) }}, kho sửa theo tồn kho">{{ $estNum($estProposed) }}</s>
                                                @endif
                                                @if ($estQtyMode)
                                                    <input type="number" class="form-control form-control-sm est-qty-input" step="any"
                                                        min="{{ $estQtyMode === 'store' ? '0' : '0.0001' }}"
                                                        value="{{ $estPlain($estQty) }}"
                                                        data-id="{{ $item->id }}" data-saved="{{ $estPlain($estQty) }}" data-mode="{{ $estQtyMode }}"
                                                        data-url="{{ route($estRoute . ($estQtyMode === 'store' ? 'storeAdjust' : 'updateItemAmount')) }}"
                                                        @if ($estQtyMode === 'store') data-proposed="{{ $estPlain($estProposed ?? $estQty) }}" @endif
                                                        title="{{ $estQtyMode === 'store' ? 'Sửa số cần mua theo tồn kho (0 = kho đủ hàng)' : 'Sửa số lượng' }} rồi nhấn Enter hoặc bấm ra ngoài để lưu">
                                                @elseif ($item->amounts->count())
                                                    <b class="est-qty-num">{{ $estNum($estQty) }}</b>
                                                @else
                                                    <span class="md-empty">—</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            {{ $estUnit ? ($estUnit->unit_short_name ?: $estUnit->unit_name) : '' }}
                                            @unless ($estUnit)
                                                <span class="md-empty">—</span>
                                            @endunless
                                        </td>
                                        <td class="text-right">
                                            @if ($item->category_id)
                                                {{ $estNum($storeStock[$item->category_id] ?? 0) }}
                                            @else
                                                <span class="md-empty">—</span>
                                            @endif
                                        </td>
                                        <td class="md-sub est-creator">
                                            {{ $item->updated_by ?: $item->created_by ?: '—' }}
                                            <br><small class="text-muted">{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d/m/Y') : '' }}</small>
                                        </td>
                                        <td>
                                            @if ($canEditItems && user_can('estimate_vpp_update'))
                                                <div class="md-actions">
                                                    <form class="form-md-confirm d-inline" action="{{ route($estRoute . 'deleteItem') }}" method="POST"
                                                        data-title="Xoá VPP khỏi phiếu?"
                                                        data-text="VPP &quot;{{ $item->display_name }}&quot; sẽ bị xoá khỏi phiếu {{ $list->code }}."
                                                        data-danger="1">
                                                        @csrf
                                                        <input type="hidden" name="id" value="{{ $item->id }}">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Xoá">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                            @if ($storeView ?? false)
                                                {{-- HC-Kho VPP: nhận hàng, nhập kho rồi Hoàn thành từng VPP --}}
                                                @include('pages.estimate.VppEstimate.storeItemStatus')
                                            @else
                                                {{-- Hành Chính: huỷ VPP không mua (Hoàn thành do HC-Kho VPP xác nhận khi nhận hàng) --}}
                                                @include('pages.estimate.shared.itemStatus', ['trackPermission' => 'estimate_vpp_tracking', 'singleSideCancel' => true, 'hideComplete' => true])
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <style>
        /*
        | TIÊU ĐỀ BẢNG CỐ ĐỊNH KHI CUỘN - position: sticky ngay trên <th> gốc nên tiêu đề và
        | thân bảng luôn chung một bảng, cột không bao giờ lệch (FixedHeader chép tiêu đề ra
        | bảng nổi riêng nên lệch cột với bảng có Responsive).
        |
        | Sticky chỉ bám được cửa sổ khi không thẻ cha nào cắt overflow: mở .table-responsive
        | của trang này ra - bảng đã bật Responsive (cột thừa tự thu gọn) nên không cần cuộn ngang.
        | --est-sticky-top = chiều cao topNAV cố định, JS bên dưới đo lại cho đúng.
        */
        .est-detail-table {
            overflow: visible;
        }

        .est-detail-table #mdTable tbody td {
            vertical-align: middle;
        }

        .est-qty-line {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            min-height: 26px;
            line-height: 26px;
            white-space: nowrap;
        }

        td:not(.text-right) > .est-qty-line {
            justify-content: flex-start;
        }

        .est-qty-num {
            font-size: 0.95rem;
            color: var(--text-main);
        }

        /* Ô sửa số lượng ngay trên dòng: trông như chữ, rê chuột / bấm vào mới hiện khung */
        .est-qty-input {
            width: 96px;
            height: 30px;
            padding: 2px 8px;
            text-align: right;
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text-main);
            background: transparent;
            border: 1px dashed var(--primary-lighter);
            border-radius: 6px;
            transition: border-color .15s, background-color .3s, box-shadow .15s;
            -moz-appearance: textfield;
        }

        .est-qty-input::-webkit-outer-spin-button,
        .est-qty-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .est-qty-input:hover {
            border-style: solid;
            background: #fff;
        }

        .est-qty-input:focus {
            background: #fff;
            border: 1px solid var(--primary);
            box-shadow: 0 0 0 3px var(--primary-soft);
            outline: none;
        }

        .est-qty-input.is-saving {
            opacity: .55;
            pointer-events: none;
        }

        .est-qty-input.is-saved {
            border: 1px solid #22C55E;
            background: #F0FDF4;
        }

        .est-qty-input.is-invalid {
            border: 1px solid #EF4444;
            background: #FEF2F2;
        }

        .est-creator {
            line-height: 1.4;
        }

        .est-qty-proposed {
            color: #94A3B8;
            font-size: 0.82rem;
        }

        .est-basis {
            margin-top: 2px;
            max-width: 520px;
            white-space: normal;
        }

        .est-store-check {
            margin-bottom: 12px;
            padding: 10px 16px;
            border-radius: var(--border-radius-md, 8px);
            background: #FFFBEB;
            border: 1px solid #FCD34D;
            color: #92400E;
        }

        .est-store-check.is-checked {
            background: #F0FDF4;
            border-color: #86EFAC;
            color: #166534;
        }

        .est-detail-table #mdTable thead th {
            position: sticky;
            top: var(--est-sticky-top, 57px);
            z-index: 3;
            background: var(--primary-soft);
            box-shadow: inset 0 -2px 0 var(--primary-lighter);
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function estStickyTop() {
                var height = $('.main-header').outerHeight() || 57;

                document.documentElement.style.setProperty('--est-sticky-top', height + 'px');
            }

            estStickyTop();
            $(window).on('resize', estStickyTop);

            /*
            | SỬA SỐ LƯỢNG NGAY TRÊN DÒNG - Enter hoặc rời ô thì gửi ngầm tới data-url của ô
            | (header X-WMS-Soft: middleware SoftSubmit trả JSON {success, error, warning}):
            |   - data-mode="hc"   : Hành Chính -> updateItemAmount (> 0); bỏ số gạch ngang cũ.
            |     Còn phải gửi kho kiểm tra lại (warning) thì tải lại trang để hiện đúng trạng thái phiếu.
            |   - data-mode="store": HC-Kho VPP -> storeAdjust (>= 0); số Hành Chính lập (data-proposed)
            |     hiện gạch ngang khi khác số kho sửa.
            */
            var estToken = @json(csrf_token());

            function estQtyToast(icon, text) {
                if (!window.Swal) return;
                Swal.fire({ toast: true, position: 'top-end', icon: icon, title: text, showConfirmButton: false, timer: 2200, timerProgressBar: true });
            }

            function estQtySave(input) {
                var $input = $(input);
                var value = $.trim($input.val());
                var saved = String($input.data('saved'));
                var isStore = $input.data('mode') === 'store';

                if (value === saved || $input.hasClass('is-saving')) return;

                if (value === '' || isNaN(parseFloat(value)) || (isStore ? parseFloat(value) < 0 : !(parseFloat(value) > 0))) {
                    $input.addClass('is-invalid');
                    estQtyToast('error', isStore ? 'Số lượng không được âm (nhập 0 nếu kho đủ hàng).' : 'Số lượng phải lớn hơn 0 (không mua thì xoá VPP khỏi phiếu).');
                    $input.val(saved);
                    setTimeout(function() { $input.removeClass('is-invalid'); }, 1500);
                    return;
                }

                var body = new FormData();
                body.append('_token', estToken);
                body.append('id', $input.data('id'));
                body.append('amount', value);

                $input.removeClass('is-saved is-invalid').addClass('is-saving');

                fetch($input.data('url'), {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin',
                    headers: { 'X-WMS-Soft': '1', 'X-WMS-Page': window.location.href, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function(response) {
                    return response.json();
                }).then(function(data) {
                    $input.removeClass('is-saving');

                    if (data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }

                    if (data.error) {
                        $input.val(saved).addClass('is-invalid');
                        setTimeout(function() { $input.removeClass('is-invalid'); }, 1500);
                        if (window.Swal) Swal.fire({ icon: 'error', title: 'Không lưu được', text: data.error, confirmButtonColor: '#2E7BC4' });
                        return;
                    }

                    $input.data('saved', value).attr('data-saved', value).addClass('is-saved');
                    estQtyProposed($input, value);
                    $input.closest('td').attr('data-order', value);
                    setTimeout(function() { $input.removeClass('is-saved'); }, 1500);

                    if (data.warning) {
                        if (window.Swal) {
                            Swal.fire({ icon: 'warning', title: data.success || 'Đã lưu', text: data.warning, confirmButtonColor: '#2E7BC4' })
                                .then(function() { window.location.reload(); });
                        } else {
                            window.location.reload();
                        }
                        return;
                    }

                    estQtyToast('success', data.success || 'Đã lưu số lượng');
                }).catch(function() {
                    $input.removeClass('is-saving').val(saved).addClass('is-invalid');
                    setTimeout(function() { $input.removeClass('is-invalid'); }, 1500);
                    estQtyToast('error', 'Không kết nối được máy chủ, số lượng chưa lưu.');
                });
            }

            // Số Hành Chính lập gạch ngang cạnh ô: kho sửa khác số đó thì hiện, Hành Chính sửa lại thì bỏ
            function estQtyProposed($input, value) {
                var $line = $input.closest('.est-qty-line');
                var proposed = $input.data('mode') === 'store' ? String($input.data('proposed')) : null;

                $line.find('.est-qty-proposed').remove();

                if (proposed !== null && Math.abs(parseFloat(proposed) - parseFloat(value)) >= 0.00005) {
                    $('<s class="est-qty-proposed">').text(proposed)
                        .attr('title', 'Hành Chính lập ' + proposed + ', kho sửa theo tồn kho')
                        .insertBefore($input);
                }
            }

            $(document).on('keydown', '.est-qty-input', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.blur();
                } else if (e.key === 'Escape') {
                    $(this).val($(this).data('saved'));
                    this.blur();
                }
            });

            $(document).on('change blur', '.est-qty-input', function() { estQtySave(this); });

            // Lăn chuột trên ô số không được tự đổi số lượng
            $(document).on('wheel', '.est-qty-input', function() { if (document.activeElement === this) this.blur(); });
        });
    </script>
@endsection

@section('model')
    @if ($canEditItems)
        @include('pages.estimate.VppEstimate.itemCreate')
    @endif

    @include('pages.estimate.shared.historyModal')
    @include('pages.estimate.VppEstimate.reject')

    @if ($canSubmit ?? false)
        @include('pages.estimate.shared.submitModal')
    @endif

@endsection
