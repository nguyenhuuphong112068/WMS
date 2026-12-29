@include('pages.export.shared.assets')
@php $activeTab = \App\Support\PageTabs::active('export_chemical', $activeTab ?? 'draft'); @endphp

@php
    // transfer_out không nằm trong $types (không chọn được ở form chung, chỉ tạo qua
    // tab Đề nghị chuyển hoá chất liên phòng ban) nên gán nhãn hiển thị riêng ở đây.
    $expTypeLabel = fn($type) => match ($type) {
        'transfer_out' => 'Chuyển liên phòng ban',
        \App\Support\ChemicalReturn::TYPE => 'Trả về kho',
        default => $types[$type] ?? $type,
    };

    // Lọc Sổ sử dụng theo đúng một mã xuất nhập, mọi ngày (phiếu sử dụng + các lần trả về kho)
    $expBookCodeUrl = fn($code) => route($expRoute . 'list', ['tab' => 'book', 'book_q' => $code, 'book_from' => '', 'book_to' => '']);
@endphp

<div class="content-wrapper">
    <div class="md-page">

        <div class="card md-card">
            <div class="card-body">

                <div class="exp-tabs">
                    @tab('export_chemical', 'draft')
                    <button type="button" class="exp-tab {{ $activeTab === 'draft' ? 'is-active' : '' }}"
                        data-pane="expPaneDraft">
                        <i class="fas fa-vials mr-1"></i> Sử Dụng Hoá Chất
                        @if ($drafts->count())
                            <span class="exp-tab-count" title="Số người đang có dòng Lưu Tạm">{{ $drafts->count() }}</span>
                        @endif
                    </button>
                    @endtab
                    @tab('export_chemical', 'book')
                    <button type="button" class="exp-tab {{ $activeTab === 'book' ? 'is-active' : '' }}"
                        data-pane="expPaneBook">
                        <i class="fas fa-book mr-1"></i> Sổ sử dụng hoá chất
                    </button>
                    @endtab
                    @tab('export_chemical', 'banned')
                    <button type="button" class="exp-tab {{ $activeTab === 'banned' ? 'is-active' : '' }}"
                        data-pane="expPaneBanned">
                        <i class="fas fa-ban mr-1"></i> Hoá chất Cấm
                        {{-- Số lô đang còn tồn (chưa xuất hết) do Controller đếm, không phải
                             đếm trên trang sổ đang hiển thị --}}
                        @if ($bannedActiveLots)
                            <span class="exp-tab-count exp-tab-count-banned">{{ $bannedActiveLots }}</span>
                        @endif
                    </button>
                    @endtab
                    @tab('export_chemical', 'request')
                    <button type="button" class="exp-tab {{ $activeTab === 'request' ? 'is-active' : '' }}"
                        data-pane="expPaneRequest">
                        <i class="fas fa-people-arrows mr-1"></i> Đề nghị chuyển liên phòng ban
                        {{-- Cần cấp phát (mình là B) + đã cấp, chờ mình xác nhận Nhận (mình là A),
                             do Controller đếm trên toàn bộ dữ liệu chứ không chỉ trang đang xem --}}
                        @if ($transferBadgeCount)
                            <span class="exp-tab-count">{{ $transferBadgeCount }}</span>
                        @endif
                    </button>
                    @endtab
                    @tab('export_chemical', 'quarantine')
                    <button type="button" class="exp-tab {{ $activeTab === 'quarantine' ? 'is-active' : '' }}"
                        data-pane="expPaneQuarantine">
                        <i class="fas fa-biohazard mr-1"></i> Cách ly - Loại bỏ - Huỷ
                        @if ($quarantineBadge)
                            <span class="exp-tab-count">{{ $quarantineBadge }}</span>
                        @endif
                    </button>
                    @endtab
                    @tab('export_chemical', 'return')
                    <button type="button" class="exp-tab {{ $activeTab === 'return' ? 'is-active' : '' }}"
                        data-pane="expPaneReturn">
                        <i class="fas fa-undo-alt mr-1"></i> Trả hoá chất Acetonitril hoặc Methanol về kho
                    </button>
                    @endtab
                    @tab('export_chemical', 'report')
                    <button type="button" class="exp-tab {{ $activeTab === 'report' ? 'is-active' : '' }}"
                        data-pane="expPaneReport">
                        <i class="fas fa-chart-column mr-1"></i> Báo cáo theo khoảng thời gian
                    </button>
                    @endtab
                </div>

                {{-- ============ SỔ SỬ DỤNG HOÁ CHẤT ============ --}}
                @tab('export_chemical', 'book')
                <div class="exp-pane {{ $activeTab === 'book' ? 'is-active' : '' }}" id="expPaneBook">

                    @include('pages.shared.rangeFilter', [
                        'rfRoute' => $expRoute . 'list',
                        'rfTab' => 'book',
                        'rfPrefix' => 'book_',
                        'rfRange' => $bookRange,
                        'rfPerPage' => $bookPerPage,
                        'rfKeyword' => $bookKeyword,
                        'rfDateLabel' => 'Ngày sử dụng',
                        'rfPlaceholder' => 'Mã xuất nhập, tên hoá chất, mục đích, người sử dụng...',
                        // Mặc định "Hôm nay" (ListRange::of(..., 'book_', 1) ở Controller)
                        'rfQuick' => [
                            ['label' => 'Hôm nay', 'from' => now()->format('Y-m-d'), 'to' => now()->format('Y-m-d')],
                            ['label' => '30 ngày', 'from' => now()->subDays(29)->format('Y-m-d'), 'to' => now()->format('Y-m-d')],
                            ['label' => 'Tháng này', 'from' => now()->startOfMonth()->format('Y-m-d'), 'to' => now()->format('Y-m-d')],
                            ['label' => 'Tháng trước', 'from' => now()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d'), 'to' => now()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d')],
                            ['label' => 'Quý này', 'from' => now()->startOfQuarter()->format('Y-m-d'), 'to' => now()->format('Y-m-d')],
                            ['label' => 'Năm nay', 'from' => now()->startOfYear()->format('Y-m-d'), 'to' => now()->format('Y-m-d')],
                            ['label' => 'Tất cả', 'from' => '', 'to' => ''],
                        ],
                    ])

                    @include('pages.shared.barcodeSearch', [
                        'scanTitle' => 'Quét mã vạch',
                        'scanTables' => [
                            [
                                'id' => 'mdTable',
                                'column' => 1,
                                'pane' => 'expPaneBook',
                                'label' => 'Sổ sử dụng hoá chất',
                            ],
                        ],
                    ])

                    @include('pages.shared.classificationFilter', ['clsTarget' => 'mdTable'])

                    <div class="table-responsive">
                        <table id="mdTable" class="table table-bordered table-hover w-100" data-server-paged data-server-search>
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 60px">STT</th>
                                    <th style="width: 130px">Mã Xuất Nhập</th>
                                    <th>Hoá Chất</th>
                                    <th class="text-right" style="width: 110px">Số Lượng</th>
                                    <th class="text-center" style="width: 100px">Loại</th>
                                    <th class="text-center" style="width: 105px">Ngày Sử Dụng</th>
                                    <th style="width: 200px">Mục Đích Sử Dụng</th>
                                    <th style="width: 130px">Người Sử Dụng</th>
                                    <th style="width: 130px">Người Kiểm Tra</th>
                                    <th class="text-center" style="width: 110px">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($datas as $row)
                                    @php
                                        $expAdjust = (int) ($adjustCounts[$row->id] ?? 0);
                                        // Lý do khoá nút Sửa / Khoá (chuỗi rỗng = không khoá)
                                        $expLocked = $row->quarantine_id
                                            ? 'Sinh từ phiếu cách ly ' . $row->quarantine_code . ', chỉ điều chỉnh ở tab Cách ly - Loại bỏ - Huỷ'
                                            : ($row->disposal_id ? 'Đã nằm trong đợt xin quyết định huỷ trước đây'
                                                : ($row->type === \App\Support\ChemicalReturn::TYPE ? 'Dòng trả về kho, chỉ huỷ ở tab Trả hoá chất Acetonitril hoặc Methanol về kho' : ''));
                                        // Phiếu ngày cũ vẫn sửa được, chỉ khoá dòng sinh từ phiếu cách ly / đợt huỷ cũ
                                        $expEditLocked = $expLocked;
                                    @endphp
                                    {{-- data-classification để bộ lọc Phụ lục / Nhóm hoá chất nhận ra dòng này --}}
                                    <tr data-classification="{{ $expCls($row->category_id) }}">
                                        <td class="text-center">{{ $datas->firstItem() + $loop->index }}</td>
                                        <td>
                                            <span class="exp-code">{{ $row->code }}</span>
                                            <div class="md-sub mt-1">
                                                <span class="md-tag">{{ $row->category_code ?: '—' }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">
                                                {{ $row->chem_name ?: '—' }}
                                                @if ($expIsSpecial($row->category_id))
                                                    <span class="badge-special-control ml-1" title="Hoá chất kiểm soát đặc biệt (Phụ lục III NĐ 24/2026)">
                                                        <i class="fas fa-shield-alt"></i>Kiểm soát đặc biệt
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($row->batch_no)
                                                <div class="md-sub">Lô {{ $row->batch_no }}</div>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <span
                                                class="exp-amount">{{ rtrim(rtrim(number_format($row->amount, 4, '.', ','), '0'), '.') }}</span>
                                            <span class="md-sub">{{ $row->unit_short_name ?: $row->unit_name }}</span>
                                            {{-- Phiếu sử dụng đã có lượng trả về kho: lượng đã trả + thực dùng, bấm để lọc sổ theo mã --}}
                                            @if ($expBookReturned = (float) ($bookReturned[$row->id] ?? 0))
                                                <div class="md-sub mt-1 text-nowrap">
                                                    <a href="{{ $expBookCodeUrl($row->code) }}" class="exp-return-link"
                                                        title="Xem phiếu sử dụng và các lần trả về kho của mã {{ $row->code }}">
                                                        <i class="fas fa-undo-alt"></i> Đã trả {{ $expNum($expBookReturned) }}
                                                    </a>
                                                    · Thực dùng <b>{{ $expNum((float) $row->amount - $expBookReturned) }}</b> {{ $row->unit_short_name ?: $row->unit_name }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="exp-badge exp-badge-{{ $row->type === 'transfer_out' ? 'transfer' : $row->type }}">
                                                {{ $expTypeLabel($row->type) }}
                                            </span>
                                            {{-- Dòng trả về kho: phiếu sử dụng gốc, bấm để lọc sổ theo mã --}}
                                            @if ($row->type === \App\Support\ChemicalReturn::TYPE && $row->return_source_date)
                                                <div class="md-sub mt-1">
                                                    <a href="{{ $expBookCodeUrl($row->code) }}" class="exp-return-link"
                                                        title="Xem phiếu sử dụng và các lần trả về kho của mã {{ $row->code }}">
                                                        của phiếu SD {{ $expDate($row->return_source_date) }} · {{ $expNum($row->return_source_amount) }} {{ $row->unit_short_name ?: $row->unit_name }}
                                                    </a>
                                                </div>
                                            @endif
                                            @if ($row->type === 'transfer_out')
                                                <div class="md-sub mt-1">
                                                    <i
                                                        class="fas fa-arrow-right-long mr-1"></i>{{ $row->to_department_short ?: $row->to_department_name ?: '—' }}
                                                </div>
                                            @endif

                                            {{-- Dòng trừ tồn của phiếu cách ly hoá chất hỏng: mã + bước hiện tại của phiếu --}}
                                            @if ($row->quarantine_code)
                                                <div class="md-sub mt-1">
                                                    <span class="{{ in_array($row->quarantine_status, ['destroyed', 'returned'], true) ? 'exp-received' : 'exp-pending' }}"
                                                        title="Phiếu cách ly {{ $row->quarantine_code }} - xem tab Cách ly - Loại bỏ - Huỷ">
                                                        {{ \App\Http\Controllers\Pages\Export\ChemicalQuarantineController::STATUSES[$row->quarantine_status] ?? $row->quarantine_status }}
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center md-sub">
                                            {{ $row->exported_date ? \Carbon\Carbon::parse($row->exported_date)->format('d/m/Y') : '—' }}
                                        </td>
                                        <td class="md-sub">
                                            @if ($row->purpose)
                                                <span class="md-note"
                                                    title="{{ $row->purpose }}">{{ $row->purpose }}</span>
                                            @else
                                                <span class="md-empty">—</span>
                                            @endif
                                        </td>
                                        <td class="md-sub">{{ $row->exported_by ?: '—' }}</td>
                                        <td class="md-sub">{{ $row->checked_by ?: '—' }}</td>
                                        <td>
                                            @if ($row->type === 'transfer_out')
                                                {{-- Phiếu cấp phát liên phòng ban: chỉ sửa/từ chối qua thao tác
                                                     Nhận / Từ chối nhận ở tab Đề nghị liên phòng ban. --}}
                                                <span class="md-empty" title="Xem/nhận/từ chối ở tab Đề nghị chuyển hoá chất liên phòng ban">—</span>
                                            @else
                                                <div class="md-actions">
                                                    {{-- Badge số lần điều chỉnh nằm ở góc trên bên phải nút Sửa --}}
                                                    <div class="exp-btn-wrap">
                                                        {{-- Dòng sinh từ phiếu cách ly (hoặc đã gom vào đợt huỷ cũ) chỉ điều chỉnh qua phiếu đó --}}
                                                        @perm(\App\Http\Controllers\Pages\Export\ChemicalExportController::UPDATE_PERMISSION)
                                                            <button type="button" class="btn btn-sm btn-warning btn-md-edit"
                                                                {{ $expEditLocked ? 'disabled' : '' }}
                                                                title="{{ $expEditLocked ?: 'Sửa' }}"
                                                                data-row="{{ json_encode([
                                                                    'id' => $row->id,
                                                                    'import_id' => $row->import_id,
                                                                    'amount' => $row->amount,
                                                                    'type' => $row->type,
                                                                    'exported_date' => $row->exported_date,
                                                                    'exported_by' => $row->exported_by,
                                                                    'purpose' => $row->purpose,
                                                                    'test_report_no' => $row->test_report_no,
                                                                    'checked_by' => $row->checked_by,
                                                                ]) }}">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        @endperm

                                                        @if ($expAdjust > 0)
                                                            <button type="button" class="exp-count-badge btn-exp-history"
                                                                title="Xem {{ $expAdjust }} lần điều chỉnh của phiếu này"
                                                                data-url="{{ route($expRoute . 'history', ['id' => $row->id]) }}"
                                                                data-title="{{ $row->code }} - {{ $row->chem_name }}">{{ $expAdjust }}</button>
                                                        @endif
                                                    </div>

                                                    @perm(\App\Http\Controllers\Pages\Export\ChemicalExportController::UPDATE_PERMISSION)
                                                        <form class="form-md-confirm d-inline"
                                                            action="{{ route($expRoute . 'deActive') }}" method="POST"
                                                            data-title="{{ $row->status_id == 1 ? 'Khoá' : 'Mở khoá' }} {{ $expLabel }}?"
                                                            data-text="{{ $row->status_id == 1 ? 'Sau khi khoá' : 'Sau khi mở khoá' }}, số lượng của phiếu &quot;{{ $row->code }}&quot; {{ $row->status_id == 1 ? 'sẽ được cộng trả lại tồn kho.' : 'sẽ bị trừ khỏi tồn kho trở lại.' }}"
                                                            data-danger="{{ $row->status_id == 1 ? '1' : '' }}">
                                                            @csrf
                                                            <input type="hidden" name="id" value="{{ $row->id }}">
                                                            <button type="submit"
                                                                class="btn btn-sm btn-{{ $row->status_id == 1 ? 'secondary' : 'primary' }}"
                                                                {{ $expLocked ? 'disabled' : '' }}
                                                                title="{{ $expLocked ?: ($row->status_id == 1 ? 'Khoá' : 'Mở khoá') }}">
                                                                <i
                                                                    class="fas fa-{{ $row->status_id == 1 ? 'lock' : 'unlock' }}"></i>
                                                            </button>
                                                        </form>
                                                    @endperm
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('pages.shared.paginator', [
                        'pgItems' => $datas,
                        'pgTab' => 'book',
                        'pgUnit' => 'phiếu sử dụng',
                    ])
                </div>
                @endtab

                {{-- ============ PHIẾU TẠM (LƯU TẠM TỪ PICKER TỒN KHO CỦA PHÒNG) ============ --}}
                @include('pages.export.ChemicalExport.draftPane')

                {{-- ============ HOÁ CHẤT CẤM (NHÓM 11 - LUẬT ĐẦU TƯ 2025, SỐ 143/2025/QH15) ============ --}}
                @include('pages.export.ChemicalExport.bannedPane')

                {{-- ============ ĐỀ NGHỊ CHUYỂN HOÁ CHẤT LIÊN PHÒNG BAN ============ --}}
                @include('pages.export.ChemicalExport.transferPane')

                {{-- ============ HOÁ CHẤT HỎNG: CÁCH LY - LOẠI BỎ - HUỶ ============ --}}
                @tab('export_chemical', 'quarantine')
                <div class="exp-pane {{ $activeTab === 'quarantine' ? 'is-active' : '' }}" id="expPaneQuarantine">
                    @include('pages.export.ChemicalExport.quarantinePane')
                </div>
                @endtab

                {{-- ============ TRẢ HOÁ CHẤT ACETONITRIL / METHANOL VỀ KHO ============ --}}
                @tab('export_chemical', 'return')
                <div class="exp-pane {{ $activeTab === 'return' ? 'is-active' : '' }}" id="expPaneReturn">
                    @include('pages.export.ChemicalExport.returnPane')
                </div>
                @endtab

                @tab('export_chemical', 'report')
                <div class="exp-pane {{ $activeTab === 'report' ? 'is-active' : '' }}" id="expPaneReport">

                    <form method="GET" action="{{ route($expRoute . 'list') }}" class="exp-range">
                        {{-- Lọc xong trang tải lại, cờ này đưa người dùng về đúng tab báo cáo --}}
                        <input type="hidden" name="tab" value="report">

                        <div class="form-group">
                            <label>Từ ngày</label>
                            <input type="date" name="from" class="form-control" value="{{ $reportFrom }}">
                        </div>

                        <div class="form-group">
                            <label>Đến ngày</label>
                            <input type="date" name="to" class="form-control" value="{{ $reportTo }}">
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter mr-1"></i> Xem báo cáo
                            </button>
                        </div>

                        <div class="exp-quick">
                            <button type="button" data-from="{{ now()->startOfMonth()->format('Y-m-d') }}"
                                data-to="{{ now()->format('Y-m-d') }}">Tháng này</button>
                            <button type="button"
                                data-from="{{ now()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d') }}"
                                data-to="{{ now()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d') }}">Tháng
                                trước</button>
                            <button type="button" data-from="{{ now()->startOfQuarter()->format('Y-m-d') }}"
                                data-to="{{ now()->format('Y-m-d') }}">Quý này</button>
                            <button type="button" data-from="{{ now()->startOfYear()->format('Y-m-d') }}"
                                data-to="{{ now()->format('Y-m-d') }}">Năm nay</button>
                        </div>
                    </form>

                    @include('pages.shared.classificationFilter', ['clsTarget' => 'expReportTable'])

                    <div class="table-responsive">
                        <table id="expReportTable" class="table table-bordered table-hover w-100">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 60px">STT</th>
                                    <th style="width: 120px">Mã Danh Mục</th>
                                    <th>Hoá Chất</th>
                                    <th class="text-center" style="width: 90px">Lượt Xuất</th>
                                    <th class="text-right" style="width: 120px">Đã Sử Dụng</th>
                                    <th class="text-right" style="width: 110px">Đã Huỷ Bỏ</th>
                                    <th class="text-right" style="width: 130px">Tổng Sử Dụng</th>
                                    <th class="text-right" style="width: 140px">Quy Đổi (Kg)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report as $row)
                                    <tr data-classification="{{ $expCls($row->category_id) }}">
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td><span class="exp-code">{{ $row->category_code }}</span></td>
                                        <td>
                                            <div class="font-weight-bold">
                                                {{ $row->chem_name ?: '—' }}
                                                @if ($expIsSpecial($row->category_id))
                                                    <span class="badge-special-control ml-1" title="Hoá chất kiểm soát đặc biệt (Phụ lục III NĐ 24/2026)">
                                                        <i class="fas fa-shield-alt"></i>Kiểm soát đặc biệt
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="md-sub">
                                                {{ $row->code_count }} mã xuất nhập · đơn vị {{ $row->unit }}
                                                @if ($row->density !== null)
                                                    · d = {{ $expNum($row->density) }} g/ml
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center md-sub" data-order="{{ $row->times }}">
                                            {{ $row->times }}
                                        </td>
                                        <td class="text-right" data-order="{{ $row->used }}">
                                            <span
                                                class="exp-amount {{ $row->used > 0 ? '' : 'md-empty' }}">{{ $expNum($row->used) }}</span>
                                            <div class="md-sub">{{ $row->unit }}</div>
                                        </td>
                                        <td class="text-right" data-order="{{ $row->cancelled }}">
                                            <span
                                                class="exp-amount {{ $row->cancelled > 0 ? '' : 'md-empty' }}">{{ $expNum($row->cancelled) }}</span>
                                        </td>
                                        <td class="text-right" data-order="{{ $row->total }}">
                                            <span class="exp-amount">{{ $expNum($row->total) }}</span>
                                            <span class="md-sub">{{ $row->unit }}</span>
                                        </td>
                                        <td class="text-right" data-order="{{ $row->total_kg ?? -1 }}">
                                            @if ($row->total_kg !== null)
                                                <span class="exp-kg">{{ $expNum($row->total_kg) }}</span>
                                                <span class="md-sub">kg</span>
                                            @else
                                                <span class="exp-kg-na" title="{{ $row->convert_note }}">Không quy
                                                    đổi</span>
                                                @if ($row->convert_cause ?? '')
                                                    <div class="kg-na-cause" title="{{ $row->convert_note }}">
                                                        <i class="fas fa-info-circle"></i>{{ $row->convert_cause }}
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @if ($report->count())
                                <tfoot>
                                    <tr>
                                        <th colspan="6" class="text-right">Tổng cộng quy đổi</th>
                                        <th class="text-right md-sub">
                                            {{ $expReportNotConvertible }} mã không quy đổi được
                                        </th>
                                        <th class="text-right">
                                            <span class="exp-kg">{{ $expNum($expReportTotalKg) }}</span>
                                            <span class="md-sub">kg</span>
                                        </th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
                @endtab

            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Tiêu đề bảng có 2 hàng (nhóm cột "Khối lượng") nên sắp xếp phải bám hàng dưới.
        // Sổ đã được Controller phân trang và cộng dồn số dư theo đúng thứ tự thời gian
        // nên tắt phân trang / sắp xếp lại của DataTables, giữ nguyên thứ tự server gửi về.
        $('#expBannedTable').DataTable({
            autoWidth: false,
            orderCellsTop: true,
            paging: false,
            info: false,
            lengthChange: false,
            ordering: false,
            language: {
                search: 'Tìm kiếm:',
                lengthMenu: 'Hiển thị _MENU_ dòng',
                info: 'Hiển thị _START_–_END_ / _TOTAL_ dòng',
                infoEmpty: 'Không có dữ liệu',
                zeroRecords: 'Không tìm thấy dòng nào phù hợp',
                emptyTable: 'Chưa có dữ liệu Sổ Hoá chất Cấm.',
                paginate: {
                    previous: 'Trước',
                    next: 'Sau'
                }
            }
        });
    });
</script>
