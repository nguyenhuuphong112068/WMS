{{--
| HC-Kho VPP xem phiếu mua hàng VPP của Hành Chính: trạng thái từng VPP + nút Hoàn thành / Hoàn tác
| khi đã nhận hàng, nhập kho (VppEstimateController::updateItemStatus complete / undo, quyền estimate_vpp_tracking).
|
| Biến vào: $item, $list, $estRoute, $canStoreComplete
--}}
@if ((int) $item->status_id === 0)
    <div>
        <span class="badge badge-danger">Đã huỷ không mua hàng</span>
        @if ($item->cancel_reason)
            <div class="text-danger small mt-1">Lý do: {{ $item->cancel_reason }}</div>
        @endif
    </div>
@elseif ($item->fulfilled_date)
    <div class="text-success mb-1"><i class="fas fa-check-circle mr-1"></i> Đã nhận: <b>{{ \Carbon\Carbon::parse($item->fulfilled_date)->format('d/m/Y') }}</b></div>
    @if ($item->fulfilled_by ?? null)
        <div class="small text-muted mb-1"><i class="fas fa-user-check mr-1"></i> {{ $item->fulfilled_by }}</div>
    @endif
    @if ($canStoreComplete ?? false)
        <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline form-md-confirm"
            data-title="Hoàn tác trạng thái?" data-text="VPP này chưa nhận được hàng?">
            @csrf
            <input type="hidden" name="id" value="{{ $item->id }}">
            <input type="hidden" name="action" value="undo">
            <button type="submit" class="btn btn-xs btn-outline-secondary" title="Hoàn tác"><i class="fas fa-undo"></i> Hoàn tác</button>
        </form>
    @endif
@elseif ($canStoreComplete ?? false)
    <form action="{{ route($estRoute . 'updateItemStatus') }}" method="POST" class="d-inline form-md-confirm"
        data-title="Xác nhận hoàn thành?" data-text="Kho đã nhận hàng và nhập kho VPP này (màn Nhập VPP)?">
        @csrf
        <input type="hidden" name="id" value="{{ $item->id }}">
        <input type="hidden" name="action" value="complete">
        <button type="submit" class="btn btn-sm btn-success" title="Kho đã nhận hàng, nhập kho"><i class="fas fa-check"></i> Hoàn thành</button>
    </form>
@elseif ($list->app_status === 'approved')
    <span class="badge badge-light">Chờ nhận hàng</span>
@endif
