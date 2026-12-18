{{--
| TAB "TỔNG HỢP ĐỀ NGHỊ" - trang Mua hàng VPP, chỉ phòng Hành Chính (bộ phận mua hàng VPP). Thay tab
| "Danh sách VPP cần mua hàng" từ 17/12/2026 (trước đó là tab con ở Sử Dụng VPP › VPP đến HC của kho).
| Gộp đề nghị cấp phát VPP các phòng gửi kho VPP theo từng VPP, lọc theo NGÀY DUYỆT, so với tồn kho
| để ra số cần mua; cột Chi Tiết Phòng Ban cho biết phòng nào đề nghị bao nhiêu.
| Tick chọn 1 / nhiều VPP -> "Lập phiếu mua hàng" mở modal summaryEstimate (sửa số lượng) -> một phiếu.
| Công thức: App\Support\VppRequestSummary. Xuất Excel: VppEstimateController::summaryExport.
|
| Biến vào: $vsSummary (VppRequestSummary::build).
--}}
@php
    $vsRows = $vsSummary['rows'];
    $vsFrom = $vsSummary['from'];
    $vsTo = $vsSummary['to'];
    $vsPrefix = 'vsum_';
    $vsPeriod = fn ($month) => \App\Support\VppRequestSummary::periodOf($month);
    $vsCurrent = \App\Support\VppRequestSummary::defaultMonth();
    $vsQuick = collect([
        'Kỳ trước' => $vsPeriod($vsCurrent->copy()->subMonthNoOverflow()),
        'Kỳ này' => $vsPeriod($vsCurrent),
        'Kỳ sau' => $vsPeriod($vsCurrent->copy()->addMonthNoOverflow()),
        'Tháng này' => [now()->startOfMonth(), now()->endOfMonth()],
    ])->map(fn ($range, $label) => ['label' => $label, 'from' => $range[0]->format('Y-m-d'), 'to' => $range[1]->format('Y-m-d')])
        ->values()->all();
    $vsCanCreate = user_can('estimate_vpp_create');
    $estNum = $estNum ?? fn($value) => rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.');
@endphp

@include('pages.shared.rangeFilter', [
    'rfRoute' => $estRoute . 'list',
    'rfTab' => 'watchlist',
    'rfPrefix' => $vsPrefix,
    'rfRange' => ['from' => $vsFrom->format('Y-m-d'), 'to' => $vsTo->format('Y-m-d')],
    'rfShowPerPage' => false,
    'rfDateLabel' => 'Ngày duyệt',
    'rfQuick' => $vsQuick,
])

<div class="vsum-head">
    <div class="vsum-stats">
        <span class="vsum-stat"><i class="fas fa-file-alt"></i> {{ $vsSummary['requestCount'] }} phiếu</span>
        <span class="vsum-stat"><i class="fas fa-building"></i> {{ $vsSummary['departmentCount'] }} phòng</span>
        <span class="vsum-stat"><i class="fas fa-boxes"></i> {{ $vsRows->count() }} VPP</span>
        <span class="vsum-stat is-buy"><i class="fas fa-shopping-cart"></i> {{ $vsSummary['buyCount'] }} VPP cần mua</span>
    </div>

    <div class="vsum-actions">
        <a href="{{ route($estRoute . 'summaryExport', [$vsPrefix . 'from' => $vsFrom->format('Y-m-d'), $vsPrefix . 'to' => $vsTo->format('Y-m-d')]) }}"
            class="btn btn-outline-success btn-sm {{ $vsRows->isEmpty() ? 'disabled' : '' }}"
            title="Xuất bảng tổng hợp ra Excel (mỗi phòng một cột)">
            <i class="fas fa-file-excel mr-1"></i> Xuất Excel
        </a>
        @if ($vsCanCreate)
            <button type="button" class="btn btn-primary btn-sm btn-vsum-create" disabled>
                <i class="fas fa-cart-plus mr-1"></i> Lập phiếu mua hàng (<span class="vsum-picked">0</span>)
            </button>
        @endif
    </div>
</div>

<div class="table-responsive">
    <table id="vppSummaryTable" class="table table-bordered table-hover w-100 vsum-table" data-no-datatable
        data-from="{{ $vsFrom->format('Y-m-d') }}" data-to="{{ $vsTo->format('Y-m-d') }}">
        <thead>
            <tr class="text-center">
                @if ($vsCanCreate)
                    <th style="width: 40px">
                        <input type="checkbox" class="vsum-check-all" title="Chọn tất cả VPP cần mua">
                    </th>
                @endif
                <th style="width: 50px">STT</th>
                <th style="width: 110px">Mã VPP</th>
                <th class="md-col-name">Tên VPP</th>
                <th style="width: 70px">ĐVT</th>
                <th style="width: 95px">Tổng Đề Nghị</th>
                <th style="width: 85px">Đã Cấp</th>
                <th style="width: 95px">Còn Phải Cấp</th>
                <th style="width: 95px" title="Tồn các lô còn hạn của kho, trừ phần đang giữ">Tồn Khả Dụng</th>
                <th style="width: 90px" title="Ngưỡng tồn tối thiểu khai ở VPP Của Phòng của kho">Tồn Tối Thiểu</th>
                <th style="width: 90px" title="Còn phải cấp + Tồn tối thiểu - Tồn khả dụng (không âm)">Cần Mua</th>
                <th style="min-width: 220px">Chi Tiết Phòng Ban</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vsRows as $row)
                @php $vsLocked = ! empty($row->purchasing); @endphp
                <tr class="{{ $row->buy > 0 && ! $vsLocked ? 'vsum-need' : '' }} {{ $vsLocked ? 'vsum-locked' : '' }}"
                    data-row="{{ json_encode([
                        'category_id' => $row->category_id,
                        'code' => $row->code,
                        'name' => $row->name,
                        'unit' => $row->unit,
                        'open' => $row->open,
                        'stock' => $row->stock,
                        'min_stock' => $row->min_stock,
                        'buy' => $row->buy,
                    ]) }}">
                    @if ($vsCanCreate)
                        <td class="text-center align-middle">
                            @if ($vsLocked)
                                <i class="fas fa-lock text-muted" title="Đã có trong phiếu mua hàng đang mở"></i>
                            @else
                                <input type="checkbox" class="vsum-check" value="{{ $row->category_id }}" data-buy="{{ $row->buy > 0 ? 1 : 0 }}">
                            @endif
                        </td>
                    @endif
                    <td class="text-center align-middle">{{ $loop->iteration }}</td>
                    <td class="align-middle"><span class="est-code">{{ $row->code }}</span></td>
                    <td class="align-middle md-col-name font-weight-bold">
                        {{ $row->name }}
                        @foreach ($row->purchasing as $ref)
                            <a href="{{ route($estRoute . 'detail', ['id' => $ref['id']]) }}" class="md-badge pending vsum-ref" title="Đã có trong phiếu mua hàng đang mở - không lập trùng">
                                <i class="fas fa-shopping-cart mr-1"></i>{{ $ref['code'] }} · {{ $ref['status'] }}
                            </a>
                        @endforeach
                    </td>
                    <td class="text-center align-middle">{{ $row->unit ?: '—' }}</td>
                    <td class="text-right align-middle font-weight-bold">{{ $estNum($row->requested) }}</td>
                    <td class="text-right align-middle text-success">{{ $row->issued > 0 ? $estNum($row->issued) : '—' }}</td>
                    <td class="text-right align-middle">{{ $row->open > 0 ? $estNum($row->open) : '—' }}</td>
                    <td class="text-right align-middle">{{ $estNum($row->stock) }}</td>
                    <td class="text-right align-middle text-muted">{{ $row->min_stock > 0 ? $estNum($row->min_stock) : '—' }}</td>
                    <td class="text-right align-middle">
                        @if ($row->buy > 0)
                            <span class="vsum-buy">{{ $estNum($row->buy) }}</span>
                        @else
                            <span class="text-success" title="Tồn kho đủ cấp"><i class="fas fa-check"></i></span>
                        @endif
                    </td>
                    <td class="align-middle">
                        <div class="vsum-depts">
                            @foreach ($row->departments as $dept)
                                <span class="vsum-dept"
                                    title="{{ $dept->name }} - {{ implode(', ', $dept->codes) }}{{ $dept->open > 0 ? ' - còn phải cấp ' . $estNum($dept->open) : ' - đã cấp xong' }}">
                                    {{ $dept->short }} <b>{{ $estNum($dept->requested) }}</b>
                                </span>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $vsCanCreate ? 12 : 11 }}" class="text-center text-muted py-4">
                        Không có đề nghị cấp phát VPP nào được duyệt từ {{ $vsFrom->format('d/m/Y') }} đến {{ $vsTo->format('d/m/Y') }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<style>
    .vsum-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }

    .vsum-stats,
    .vsum-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .vsum-stat {
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--primary);
        background: var(--primary-soft);
        border-radius: 999px;
        padding: 3px 12px;
    }

    .vsum-stat i {
        margin-right: 4px;
    }

    .vsum-stat.is-buy {
        color: #c2410c;
        background: rgba(245, 158, 11, 0.14);
    }

    .vsum-table tr.vsum-need td {
        background: rgba(245, 158, 11, 0.06);
    }

    .vsum-table tr.vsum-locked td {
        color: var(--text-muted, #64748b);
    }

    .vsum-table tr.is-picked td {
        background: var(--primary-soft) !important;
    }

    .vsum-table tbody tr:not(.vsum-locked) {
        cursor: pointer;
    }

    .vsum-ref {
        display: inline-block;
        margin-left: 6px;
        font-size: 0.74rem;
        font-weight: 600;
        text-decoration: none;
    }

    .vsum-buy {
        display: inline-block;
        min-width: 48px;
        font-weight: 700;
        color: #c2410c;
        background: rgba(245, 158, 11, 0.16);
        border-radius: 6px;
        padding: 1px 8px;
    }

    .vsum-depts {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .vsum-dept {
        font-size: 0.78rem;
        border: 1px solid var(--primary-lighter);
        background: #ffffff;
        color: var(--text-main);
        border-radius: 999px;
        padding: 1px 8px;
        white-space: nowrap;
        cursor: default;
    }

    .vsum-dept b {
        color: var(--primary);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var $table = $('#vppSummaryTable');

        function vsumRefresh() {
            var $checks = $table.find('.vsum-check');
            var picked = $checks.filter(':checked');

            $checks.each(function() {
                $(this).closest('tr').toggleClass('is-picked', this.checked);
            });
            $('.vsum-picked').text(picked.length);
            $('.btn-vsum-create').prop('disabled', !picked.length);

            // Ô "chọn tất cả" = mọi VPP Cần mua > 0 đang mở được
            var $buy = $checks.filter('[data-buy="1"]');
            $table.find('.vsum-check-all').prop('checked', $buy.length > 0 && $buy.filter(':checked').length === $buy.length);
        }

        $table.on('change', '.vsum-check', vsumRefresh);

        $table.on('change', '.vsum-check-all', function() {
            $table.find('.vsum-check[data-buy="1"]').prop('checked', this.checked);
            vsumRefresh();
        });

        // Bấm vào dòng cũng tick được (trừ khi bấm vào link / ô tick)
        $table.on('click', 'tbody tr', function(e) {
            if ($(e.target).is('input, a') || $(e.target).closest('a').length) return;
            var $box = $(this).find('.vsum-check');
            if ($box.length) $box.prop('checked', !$box.prop('checked')).trigger('change');
        });

        // Mở modal lập phiếu với các dòng đã chọn (summaryEstimate.blade.php)
        $('.btn-vsum-create').on('click', function() {
            var rows = $table.find('.vsum-check:checked').map(function() {
                return $(this).closest('tr').data('row');
            }).get();

            if (window.vsumOpenCreate) window.vsumOpenCreate(rows, $table.data('from'), $table.data('to'));
        });

        vsumRefresh();
    });
</script>
