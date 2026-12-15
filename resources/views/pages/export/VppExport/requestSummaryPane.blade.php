{{--
| TAB CON "TỔNG HỢP ĐỀ NGHỊ" - card "Đề nghị cấp phát VPP các phòng gửi đến" (tab VPP đến HC), chỉ
| phòng giữ kho VPP. Gộp đề nghị của mọi phòng trong MỘT THÁNG CẤP PHÁT theo từng VPP, so với tồn kho
| để ra số cần mua; cột Chi Tiết Phòng Ban cho biết phòng nào đề nghị bao nhiêu.
| Cách chia tháng + công thức: App\Support\VppRequestSummary. Xuất Excel: VppExportController::vppSummaryExport.
|
| Biến vào: $vsSummary (VppRequestSummary::build), $vsSubKey (tham số giữ tab con, vd. vsub_recv).
--}}
@php
    $vsMonth = $vsSummary['month'];
    $vsParam = \App\Support\VppRequestSummary::MONTH_PARAM;
    $vsRows = $vsSummary['rows'];
    $vsLink = fn ($month) => route($expRoute . 'list', [
        'tab' => $mtTab,
        $vsSubKey => \App\Support\VppRequestSummary::SUB_VALUE,
        $vsParam => $month->format('Y-m'),
    ]);
    $vsDefault = \App\Support\VppRequestSummary::defaultMonth();
    $vsQuick = [
        ['label' => 'Tháng trước', 'month' => $vsDefault->copy()->subMonthNoOverflow()],
        ['label' => 'Tháng cấp phát kỳ này', 'month' => $vsDefault],
        ['label' => 'Tháng sau', 'month' => $vsDefault->copy()->addMonthNoOverflow()],
    ];
@endphp

<form method="GET" action="{{ route($expRoute . 'list') }}" class="rgf-box rgf-inline md-tablebar-item vsum-filter">
    <input type="hidden" name="tab" value="{{ $mtTab }}">
    <input type="hidden" name="{{ $vsSubKey }}" value="{{ \App\Support\VppRequestSummary::SUB_VALUE }}">

    <div class="rgf-row">
        <div class="rgf-field">
            <a href="{{ $vsLink($vsMonth->copy()->subMonthNoOverflow()) }}" class="btn btn-sm btn-light vsum-step" title="Tháng trước">
                <i class="fas fa-chevron-left"></i>
            </a>
            <label for="vsumMonth">Tháng cấp phát</label>
            <input type="month" id="vsumMonth" name="{{ $vsParam }}" class="form-control" value="{{ $vsMonth->format('Y-m') }}">
            <a href="{{ $vsLink($vsMonth->copy()->addMonthNoOverflow()) }}" class="btn btn-sm btn-light vsum-step" title="Tháng sau">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>

        <div class="rgf-field">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter mr-1"></i> Lọc
            </button>
        </div>

        <div class="rgf-quick">
            @foreach ($vsQuick as $vsBtn)
                <a href="{{ $vsLink($vsBtn['month']) }}"
                    class="vsum-quick {{ $vsBtn['month']->format('Y-m') === $vsMonth->format('Y-m') ? 'is-active' : '' }}">{{ $vsBtn['label'] }}</a>
            @endforeach
        </div>

        <span class="vsum-period" title="Đề nghị tính vào tháng {{ $vsMonth->format('m/Y') }} theo ngày gửi">
            <i class="far fa-calendar-alt mr-1"></i>Gửi {{ $vsSummary['from']->format('d/m/Y') }} - {{ $vsSummary['to']->copy()->subDay()->format('d/m/Y') }}
        </span>

        <a href="{{ route($expRoute . 'vppSummaryExport', [$vsParam => $vsMonth->format('Y-m')]) }}"
            class="btn btn-success btn-sm vsum-export {{ $vsRows->isEmpty() ? 'disabled' : '' }}"
            title="Xuất bảng tổng hợp tháng {{ $vsMonth->format('m/Y') }} ra Excel (mỗi phòng một cột)">
            <i class="fas fa-file-excel mr-1"></i> Xuất Excel
        </a>
    </div>
</form>

<div class="vsum-stats">
    <span class="vsum-stat"><i class="fas fa-file-alt"></i> {{ $vsSummary['requestCount'] }} phiếu</span>
    <span class="vsum-stat"><i class="fas fa-building"></i> {{ $vsSummary['departmentCount'] }} phòng</span>
    <span class="vsum-stat"><i class="fas fa-boxes"></i> {{ $vsRows->count() }} VPP</span>
    <span class="vsum-stat is-buy"><i class="fas fa-shopping-cart"></i> {{ $vsSummary['buyCount'] }} VPP cần mua</span>
</div>

<div class="table-responsive">
    <table id="matVppSummaryTable" class="table table-bordered table-hover w-100 exp-req-table vsum-table">
        <thead>
            <tr class="text-center">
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
                <tr class="{{ $row->buy > 0 ? 'vsum-need' : '' }}">
                    <td class="text-center align-middle">{{ $loop->iteration }}</td>
                    <td class="align-middle"><span class="exp-code font-weight-bold">{{ $row->code }}</span></td>
                    <td class="align-middle md-col-name font-weight-bold">{{ $row->name }}</td>
                    <td class="text-center align-middle">{{ $row->unit ?: '—' }}</td>
                    <td class="text-right align-middle font-weight-bold" data-order="{{ $row->requested }}">{{ $expNum($row->requested) }}</td>
                    <td class="text-right align-middle text-success" data-order="{{ $row->issued }}">{{ $row->issued > 0 ? $expNum($row->issued) : '—' }}</td>
                    <td class="text-right align-middle" data-order="{{ $row->open }}">{{ $row->open > 0 ? $expNum($row->open) : '—' }}</td>
                    <td class="text-right align-middle" data-order="{{ $row->stock }}">{{ $expNum($row->stock) }}</td>
                    <td class="text-right align-middle text-muted" data-order="{{ $row->min_stock }}">{{ $row->min_stock > 0 ? $expNum($row->min_stock) : '—' }}</td>
                    <td class="text-right align-middle" data-order="{{ $row->buy }}">
                        @if ($row->buy > 0)
                            <span class="vsum-buy">{{ $expNum($row->buy) }}</span>
                        @else
                            <span class="text-success" title="Tồn kho đủ cấp"><i class="fas fa-check"></i></span>
                        @endif
                    </td>
                    <td class="align-middle">
                        <div class="vsum-depts">
                            @foreach ($row->departments as $dept)
                                <span class="vsum-dept {{ $dept->signing ? 'is-signing' : '' }}"
                                    title="{{ $dept->name }} - {{ implode(', ', $dept->codes) }}{{ $dept->open > 0 ? ' - còn phải cấp ' . $expNum($dept->open) : ' - đã cấp xong' }}{{ $dept->signing ? ' - có phiếu đang chờ ký' : '' }}">
                                    {{ $dept->short }} <b>{{ $expNum($dept->requested) }}</b>
                                </span>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center text-muted py-4">Không có đề nghị cấp phát VPP nào cho tháng {{ $vsMonth->format('m/Y') }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@once
    <style>
        .vsum-filter .rgf-field input[type="month"] {
            width: 150px;
        }

        .vsum-step {
            padding: 2px 8px;
            border: 1px solid var(--primary-lighter);
            color: var(--primary);
            border-radius: var(--border-radius-md, 8px);
            transition: all 0.2s;
        }

        .vsum-step:hover {
            background: var(--primary-soft);
            color: var(--primary-dark);
        }

        .rgf-quick a.vsum-quick {
            border: 1px solid var(--primary-lighter);
            background: #ffffff;
            color: var(--primary);
            border-radius: 999px;
            padding: 2px 10px;
            font-size: 0.78rem;
            text-decoration: none;
            transition: all 0.2s;
        }

        .rgf-quick a.vsum-quick:hover,
        .rgf-quick a.vsum-quick.is-active {
            background: var(--primary);
            color: #ffffff;
        }

        .vsum-period {
            font-size: 0.8rem;
            color: var(--primary-dark);
            background: var(--primary-soft);
            border-radius: 999px;
            padding: 3px 10px;
            white-space: nowrap;
        }

        .vsum-export {
            margin-left: auto;
            border-radius: var(--border-radius-md, 8px);
        }

        .vsum-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 8px 0;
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

        .vsum-dept.is-signing {
            border-style: dashed;
            border-color: #f59e0b;
        }
    </style>
@endonce
