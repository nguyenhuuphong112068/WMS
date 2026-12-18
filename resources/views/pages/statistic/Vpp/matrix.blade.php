{{--
    Bảng ma trận VPP x bộ phận của trang Thống Kê VPP.
    Tham số: $matrix (['departments' => [id => {name, shortName}], 'items' => [...]]),
             $metrics ([khoá số liệu => nhãn cột]), $emptyText.
    Mỗi bộ phận một cụm cột theo $metrics, cụm cuối "Tổng" cộng theo mặt hàng.
--}}
@php
    $mxSpan = count($metrics);
    $mxTwoRows = $mxSpan > 1;
@endphp

@if ($matrix['items'])
    <div class="st-matrix-wrap">
        <table class="table table-bordered table-sm st-matrix mb-0">
            <thead>
                <tr>
                    <th class="st-fix st-fix-1 text-center" @if ($mxTwoRows) rowspan="2" @endif>STT</th>
                    <th class="st-fix st-fix-2" @if ($mxTwoRows) rowspan="2" @endif>VPP</th>
                    <th class="st-fix st-fix-3" @if ($mxTwoRows) rowspan="2" @endif>ĐVT</th>
                    @foreach ($matrix['departments'] as $department)
                        <th class="text-center st-dept" colspan="{{ $mxSpan }}" title="{{ $department->name }}">
                            {{ $department->shortName ?: $department->name }}
                        </th>
                    @endforeach
                    <th class="text-center st-total" colspan="{{ $mxSpan }}">Tổng</th>
                </tr>
                @if ($mxTwoRows)
                    <tr>
                        @foreach ($matrix['departments'] as $department)
                            @foreach ($metrics as $label)
                                <th class="text-right st-sub {{ $loop->first ? 'st-dept-start' : '' }}">{{ $label }}</th>
                            @endforeach
                        @endforeach
                        @foreach ($metrics as $label)
                            <th class="text-right st-sub st-total {{ $loop->first ? 'st-dept-start' : '' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                @endif
            </thead>
            <tbody>
                @foreach ($matrix['items'] as $item)
                    <tr>
                        <td class="st-fix st-fix-1 text-center">{{ $loop->iteration }}</td>
                        <td class="st-fix st-fix-2">
                            <div class="font-weight-bold">{{ $item['name'] }}</div>
                            @if ($item['code'])
                                <span class="md-tag">{{ $item['code'] }}</span>
                            @endif
                        </td>
                        <td class="st-fix st-fix-3">{{ $item['unit'] ?: '—' }}</td>
                        @foreach ($matrix['departments'] as $departmentId => $department)
                            @php $cell = $item['cells'][$departmentId] ?? null; @endphp
                            @foreach ($metrics as $key => $label)
                                <td class="text-right {{ $loop->first ? 'st-dept-start' : '' }}">{{ $cell ? $stNum($cell[$key] ?? 0) : '' }}</td>
                            @endforeach
                        @endforeach
                        @foreach ($metrics as $key => $label)
                            <td class="text-right font-weight-bold st-total {{ $loop->first ? 'st-dept-start' : '' }}">{{ $stNum($item['total'][$key] ?? 0) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="st-empty">
        <i class="fas fa-box-open"></i>
        {{ $emptyText }}
    </div>
@endif
