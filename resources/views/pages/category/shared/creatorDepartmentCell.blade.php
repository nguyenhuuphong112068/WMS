{{--
| Ô "Bộ Phận Tạo" của Danh mục công ty Vật Tư / Hoá Chất / Chất Chuẩn.
|
| $trail: một phần tử của App\Support\CategoryDepartmentTrail::byCategory() (null nếu mã không có lịch sử).
| - Chip xanh đậm : phòng ban đã tạo mã (phòng đang chọn lúc bấm Thêm mới).
| - Chip viền đứt: các phòng ban khác đã cập nhật mã sau đó.
| Mã tạo trước khi hệ thống ghi phòng: hiện nguồn nạp (CMS 3.0, SMS 2.0...) hoặc "Chưa ghi nhận".
--}}
@php
    $cdtCreator = $trail['creator'] ?? null;
    $cdtSource = $trail['source'] ?? null;
    $cdtUpdaters = $trail['updaters'] ?? [];
    $cdtTime = fn($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y H:i') : '';
    // "Người tạo, ngày giờ tạo" cho tooltip
    $cdtWho = implode(', ', array_filter([$trail['created_by'] ?? null, $cdtTime($trail['created_at'] ?? null)]));
@endphp
<td data-order="{{ $cdtCreator['short'] ?? ($cdtSource ?? '') }}">
    @if ($cdtCreator)
        <div class="cat-chips">
            <span class="cat-chip creator"
                title="Bộ phận tạo: {{ $cdtCreator['name'] }}{{ $cdtWho ? ' - ' . $cdtWho : '' }}">{{ $cdtCreator['short'] }}</span>
        </div>
    @elseif ($cdtSource)
        <span class="cat-chip source"
            title="Mã nạp từ {{ $cdtSource }}{{ $trail['created_at'] ? ' lúc ' . $cdtTime($trail['created_at']) : '' }}, không có bộ phận tạo">{{ $cdtSource }}</span>
    @else
        <span class="md-empty"
            title="{{ $trail ? 'Mã tạo trước khi hệ thống ghi bộ phận tạo' . ($cdtWho ? ' (' . $cdtWho . ')' : '') : 'Không có lịch sử tạo mã' }}">Chưa
            ghi nhận</span>
    @endif

    @if ($cdtUpdaters)
        <div class="cdt-updaters">
            <span class="cdt-label">Cập nhật:</span>
            @foreach ($cdtUpdaters as $updater)
                <span class="cat-chip updater"
                    title="Bộ phận cập nhật: {{ $updater['name'] }} - {{ $updater['times'] }} lần, gần nhất {{ $cdtTime($updater['last_at']) }} ({{ $updater['last_by'] }})">{{ $updater['short'] }}</span>
            @endforeach
        </div>
    @endif
</td>
