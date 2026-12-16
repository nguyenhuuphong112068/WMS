@include('pages.import.shared.assets')
@php $activeTab = \App\Support\PageTabs::active('import_vpp', $activeTab ?? 'book'); @endphp

@php
    $impToday = \Carbon\Carbon::today();
@endphp

<div class="content-wrapper">
    <div class="md-page">
        <div class="card md-card">
            <div class="card-body">

                <div class="imp-tabs">
                    @tab('import_vpp', 'check')
                    <button type="button" class="imp-tab {{ $activeTab === 'check' ? 'is-active' : '' }}" data-pane="impPaneCheck">
                        <i class="fas fa-clipboard-check mr-1"></i> Nhập VPP
                        @if ($pendingCount > 0)
                            <span class="imp-tab-count">{{ $pendingCount }}</span>
                        @endif
                    </button>
                    @endtab
                    @tab('import_vpp', 'book')
                    <button type="button" class="imp-tab {{ $activeTab === 'book' ? 'is-active' : '' }}" data-pane="impPaneBook">
                        <i class="fas fa-book mr-1"></i> Sổ nhập VPP
                    </button>
                    @endtab
                </div>

                {{-- ============ SỔ NHẬP VPP ============ --}}
                @tab('import_vpp', 'book')
                <div class="imp-pane {{ $activeTab === 'book' ? 'is-active' : '' }}" id="impPaneBook">

                @endtab

                @include('pages.shared.rangeFilter', [
                    'rfRoute' => $impRoute . 'list',
                    'rfPrefix' => 'book_',
                    'rfRange' => $bookRange,
                    'rfPerPage' => $bookPerPage,
                    'rfKeyword' => $bookKeyword,
                    'rfDateLabel' => 'Ngày nhập',
                    'rfPlaceholder' => 'Mã xuất nhập, tên VPP, số lô, hoá đơn, vị trí, ghi chú...',
                ])

                @include('pages.shared.barcodeSearch', [
                    'scanTitle' => 'Quét mã QR',
                    'scanTables' => [
                        ['id' => 'mdTable', 'column' => 1, 'pane' => 'impPaneBook', 'label' => 'Sổ nhập VPP'],
                    ],
                ])

                <div class="table-responsive">
                    <table id="mdTable" class="table table-bordered table-hover w-100" data-server-paged>
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 45px">STT</th>
                                <th style="width: 165px">Mã Xuất Nhập</th>
                                <th>VPP</th>
                                <th style="width: 130px">Loại Nhập</th>
                                <th style="width: 150px">Nhóm Mua Hàng</th>
                                <th class="text-right" style="width: 110px">Số Lượng</th>
                                <th style="width: 110px">Số Lô</th>
                                <th style="width: 120px">Số Hoá Đơn</th>
                                <th class="text-center" style="width: 100px">Ngày Hoá Đơn</th>
                                <th style="width: 170px">Vị Trí Lưu Trữ</th>
                                <th class="text-center" style="width: 95px">Ngày Nhập</th>
                                <th class="text-center" style="width: 110px">Hạn Dùng</th>
                                <th style="width: 160px">Mục Đích Sử Dụng</th>
                                <th style="width: 150px">Tình Trạng</th>
                                <th class="text-center" style="width: 60px" title="File hồ sơ đính kèm"><i
                                        class="fas fa-paperclip"></i></th>
                                <th class="text-center" style="width: 135px">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($datas as $row)
                                @include('pages.import.VppImport.bookRow', ['stt' => $datas->firstItem() + $loop->index])
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('pages.shared.paginator', ['pgItems' => $datas, 'pgUnit' => 'phiếu nhập'])

                </div>
                {{-- ============ CHỜ KIỂM TRA ============ --}}
                @tab('import_vpp', 'check')
                <div class="imp-pane {{ $activeTab === 'check' ? 'is-active' : '' }}" id="impPaneCheck">
                    <div class="md-toolbar">
                        @perm('import_vpp_create')
                            @if ($canCreateHere)
                                <button type="button" class="btn btn-primary btn-md-create">
                                    <i class="fas fa-plus mr-1"></i> Nhập VPP
                                </button>
                            @else
                                {{-- Chỉ phòng giữ kho VPP (Dữ Liệu Gốc > Phòng Ban) nhập VPP --}}
                                <button type="button" class="btn btn-primary" disabled>
                                    <i class="fas fa-plus mr-1"></i> Nhập VPP
                                </button>
                                <span class="text-muted small ml-2"><i class="fas fa-lock mr-1"></i>Chỉ phòng giữ kho VPP được nhập VPP</span>
                            @endif
                        @endperm
                    </div>
                    <div class="table-responsive">
                        <table id="mdTableCheck" class="table table-bordered table-hover w-100 md-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px">STT</th>
                                    <th style="width: 165px">Mã Xuất Nhập</th>
                                    <th>VPP</th>
                                    <th class="text-right" style="width: 110px">Số Lượng</th>
                                    <th style="width: 110px">Số Lô</th>
                                    <th style="width: 120px">Số Hoá Đơn</th>
                                    <th class="text-center" style="width: 95px">Ngày Nhập</th>
                                    <th class="text-center" style="width: 110px">Hạn Dùng</th>
                                    <th style="width: 170px">Vị Trí Biệt Trữ</th>
                                    <th class="text-center" style="width: 150px">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingRows as $row)
                                    @php
                                        $pendingAmount =
                                            $impNum($row->amount) .
                                            ' ' .
                                            ($row->unit_short_name ?: $row->unit_name);
                                        $pendingLocation = $row->location_code
                                            ? $row->location_code .
                                                ($row->warehouse_name ? ' — ' . $row->warehouse_name : '')
                                            : 'Chưa định khu';
                                        $pendingCodeBadge = \App\Support\ZoneType::badge($row->location_id, $row->location_zone_type ?? null, $row->location_color ?? null);
                                    @endphp
                                    <tr data-import-id="{{ $row->id }}">
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="imp-code font-weight-bold"
                                                style="--chip: {{ $pendingCodeBadge['bg'] }}; --chip-text: {{ $pendingCodeBadge['text'] }}">{{ $row->code }}</div>
                                            <div class="md-sub small text-muted mt-1">{{ $row->category_code ?: '—' }}</div>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">{{ $row->material_name ?: '—' }}</div>
                                            <div class="md-sub small text-muted">
                                                NSX:
                                                {{ $row->manufacturer_short_name ?: ($row->manufacturer_name ?: '—') }}
                                            </div>
                                        </td>
                                        <td class="text-right">
                                            <span class="imp-amount">{{ $impNum($row->amount) }}</span>
                                            <span class="md-sub">{{ $row->unit_short_name ?: $row->unit_name }}</span>
                                        </td>
                                        <td class="md-sub">{{ $row->batch_no ?: '—' }}</td>
                                        <td class="md-sub">{{ $row->invoice_number ?: '—' }}</td>
                                        <td class="text-center md-sub" data-order="{{ $row->imported_date }}">
                                            {{ $impDate($row->imported_date) }}</td>
                                        <td class="text-center md-sub"
                                            data-order="{{ $row->expired_date ?: '9999-12-31' }}">
                                            {{ $impDate($row->expired_date) }}</td>
                                        <td class="md-sub">
                                            @if ($row->location_code)
                                                {{ \App\Support\ZoneType::tag($row->location_code, $row->location_zone_type ?? null) }}
                                            @else
                                                <span class="imp-no-location">Chưa định khu</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @perm('import_vpp_update')
                                                <button type="button" class="btn btn-sm btn-success btn-imp-check"
                                                    title="Xác nhận kiểm tra - bổ sung thông tin, định khu vị trí thật"
                                                    data-row="{{ json_encode([
                                                        'id' => $row->id,
                                                        'code' => $row->code,
                                                        'material_name' => $row->material_name,
                                                        'category_id' => $row->category_id,
                                                        'amount_label' => $pendingAmount,
                                                        'imported_date_label' => $impDate($row->imported_date),
                                                        'location_label' => $pendingLocation,
                                                        'batch_no' => $row->batch_no,
                                                        'invoice_number' => $row->invoice_number,
                                                        'invoice_date' => $row->invoice_date,
                                                        'expired_date' => $row->expired_date,
                                                        'location_id' => $row->location_id,
                                                        'purpose' => $row->purpose,
                                                        // Tách lô theo vị trí: số lượng lô + định khu đã khai ở danh mục
                                                        'amount' => (float) $row->amount,
                                                        'unit' => $row->unit_short_name ?: $row->unit_name,
                                                        'default_location_ids' => $checkDefaultLocations[$row->category_id] ?? [],
                                                    ]) }}">
                                                    <i class="fas fa-clipboard-check mr-1"></i> Kiểm tra
                                                </button>
                                            @endperm
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endtab

            </div>
        </div>
    </div>
</div>
