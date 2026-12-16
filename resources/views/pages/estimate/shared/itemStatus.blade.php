{{--
| Trạng thái + nút xử lý của MỘT mục dự trù đã duyệt (trang chi tiết phiếu), dùng chung cho
| dự trù vật tư / hoá chất / chất chuẩn.
|
| Huỷ mục cần XÁC NHẬN CỦA HAI BÊN: phòng đề nghị bấm Huỷ ở đây, bộ phận mua hàng (mở phiếu từ
| tab "Đơn dự trù đã được phê duyệt" - $purchaserView) thấy Đồng ý huỷ / Không đồng ý ngay trên
| mục, chỉ khi phòng đề nghị đã bấm huỷ - xem App\Http\Controllers\Concerns\EstimateItemCancel.
|
| Biến vào: $item, $list, $estRoute, $trackPermission (vd. 'estimate_material_tracking'),
|           $purchaserView, $readOnly, $singleSideCancel (VPP: phòng lập = bộ phận mua hàng, huỷ 1 lần),
|           $hideComplete (VPP: Hoàn thành / Hoàn tác do HC-Kho VPP bấm - VppEstimate/storeItemStatus)
--}}
@php
    $isCancelPending = (int) $item->status_id === 1 && (($item->cancel_requester_at ?? null) || ($item->cancel_purchasing_at ?? null));
    $fulfilledBy = $item->fulfilled_by ?? null;
    // Phòng đề nghị đã bấm huỷ, chờ bộ phận mua hàng trả lời
    $awaitPurchasing = (int) $item->status_id === 1 && ($item->cancel_requester_at ?? null) && ! ($item->cancel_purchasing_at ?? null);
@endphp

@if ($list->app_status === 'approved' && ($purchaserView ?? false) && $awaitPurchasing)
    <div>
        @include('pages.estimate.shared.cancelState')

        <form action="{{ route($estRoute . 'purchaseCancel') }}" method="POST" class="d-inline mr-1 form-md-confirm"
            data-title="Đồng ý huỷ mặt hàng?" data-text="Phòng đề nghị đã đề nghị huỷ. Xác nhận thì mặt hàng bị huỷ." data-danger="1">
            @csrf
            <input type="hidden" name="id" value="{{ $item->id }}">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-check mr-1"></i>Đồng ý huỷ</button>
        </form>
        <form action="{{ route($estRoute . 'purchaseCancel') }}" method="POST" class="d-inline form-md-confirm"
            data-title="Không đồng ý huỷ?" data-text="Mặt hàng sẽ tiếp tục được mua hàng.">
            @csrf
            <input type="hidden" name="id" value="{{ $item->id }}">
            <input type="hidden" name="action" value="cancel_reject">
            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times mr-1"></i>Không đồng ý</button>
        </form>
    </div>
@elseif ($list->app_status === 'approved' && ! ($readOnly ?? false) && user_can($trackPermission))
    <div>
        @if ($item->status_id == 0)
            <span class="badge badge-danger mb-1">Đã huỷ không mua hàng</span>
            @if ($item->cancel_reason)
                <div class="text-danger small mb-1">Lý do: {{ $item->cancel_reason }}</div>
            @endif
            @include('pages.estimate.shared.cancelSides')
            {{-- Đã đủ xác nhận huỷ của hai bên: trạng thái cuối, không hoàn tác --}}
        @elseif ($item->fulfilled_date)
            <div class="text-success mb-1"><i class="fas fa-check-circle mr-1"></i> Đã giao: <b>{{ \Carbon\Carbon::parse($item->fulfilled_date)->format('d/m/Y') }}</b></div>
            @if ($fulfilledBy)
                <div class="small text-muted mb-1"><i class="fas fa-user-check mr-1"></i> {{ $fulfilledBy }}</div>
            @endif
            @unless ($hideComplete ?? false)
            <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline mt-1 form-md-confirm" data-title="Hoàn tác trạng thái?" data-text="Mặt hàng này chưa được giao?">
                @csrf
                <input type="hidden" name="id" value="{{ $item->id }}">
                <input type="hidden" name="action" value="undo">
                <button type="submit" class="btn btn-xs btn-outline-secondary" title="Hoàn tác"><i class="fas fa-undo"></i> Hoàn tác</button>
            </form>
            @endunless
        @elseif ($isCancelPending)
            @include('pages.estimate.shared.cancelState')

            @if ($item->cancel_requester_at)
                <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline form-md-confirm" data-title="Rút lại đề nghị huỷ?" data-text="Mặt hàng sẽ tiếp tục được mua hàng.">
                    @csrf
                    <input type="hidden" name="id" value="{{ $item->id }}">
                    <input type="hidden" name="action" value="cancel_withdraw">
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo mr-1"></i>Rút đề nghị huỷ</button>
                </form>
            @else
                <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline mr-1 form-md-confirm" data-title="Đồng ý huỷ mặt hàng?" data-text="Bộ phận mua hàng đã đề nghị huỷ. Xác nhận thì mặt hàng bị huỷ." data-danger="1">
                    @csrf
                    <input type="hidden" name="id" value="{{ $item->id }}">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-check mr-1"></i>Đồng ý huỷ</button>
                </form>
                <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline form-md-confirm" data-title="Không đồng ý huỷ?" data-text="Mặt hàng sẽ tiếp tục được mua hàng.">
                    @csrf
                    <input type="hidden" name="id" value="{{ $item->id }}">
                    <input type="hidden" name="action" value="cancel_reject">
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times mr-1"></i>Không đồng ý</button>
                </form>
            @endif
        @else
            @if ($hideComplete ?? false)
                <span class="badge badge-light mb-1 d-inline-block" title="HC-Kho VPP xác nhận hoàn thành khi nhận hàng, nhập kho">Chờ kho nhận hàng</span>
            @else
            <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline mr-1 form-md-confirm" data-title="Xác nhận hoàn thành?" data-text="Mặt hàng này đã được giao đến khoa/phòng?">
                @csrf
                <input type="hidden" name="id" value="{{ $item->id }}">
                <input type="hidden" name="action" value="complete">
                <button type="submit" class="btn btn-sm btn-success" title="Xác nhận đã được giao"><i class="fas fa-check"></i> Hoàn thành</button>
            </form>
            @endif
            @if ($singleSideCancel ?? false)
                {{-- Phòng lập phiếu cũng là bộ phận mua hàng (dự trù VPP - Hành Chánh): huỷ ngay, không chờ bên kia --}}
                <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline form-md-confirm-cancel" data-title="Huỷ mặt hàng này?" data-text="Mặt hàng bị huỷ ngay, không hoàn tác được." data-danger="1">
                    @csrf
                    <input type="hidden" name="id" value="{{ $item->id }}">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-sm btn-danger" title="Huỷ mặt hàng"><i class="fas fa-times"></i> Huỷ</button>
                </form>
            @else
                <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline form-md-confirm-cancel" data-title="Đề nghị huỷ mặt hàng này?" data-text="Mặt hàng chỉ bị huỷ khi bộ phận mua hàng cũng xác nhận." data-danger="1">
                    @csrf
                    <input type="hidden" name="id" value="{{ $item->id }}">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-sm btn-danger" title="Đề nghị huỷ - cần bộ phận mua hàng xác nhận"><i class="fas fa-times"></i> Huỷ</button>
                </form>
            @endif
        @endif
    </div>
@elseif ($list->app_status === 'approved' && $isCancelPending)
    <div>
        @include('pages.estimate.shared.cancelState')
    </div>
@elseif ($item->status_id == 0)
    <div>
        <span class="badge badge-danger">Đã huỷ không mua hàng</span>
        @if ($item->cancel_reason)
            <div class="text-danger small mt-1">Lý do: {{ $item->cancel_reason }}</div>
        @endif
        @include('pages.estimate.shared.cancelSides')
    </div>
@elseif ($item->fulfilled_date)
    <div class="text-success"><i class="fas fa-check-circle mr-1"></i> Đã giao: <b>{{ \Carbon\Carbon::parse($item->fulfilled_date)->format('d/m/Y') }}</b></div>
    @if ($fulfilledBy)
        <div class="small text-muted"><i class="fas fa-user-check mr-1"></i> {{ $fulfilledBy }}</div>
    @endif
@endif
