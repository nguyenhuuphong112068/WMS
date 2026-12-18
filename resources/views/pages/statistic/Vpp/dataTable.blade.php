@include('pages.materData.shared.assets')

@php
    use App\Http\Controllers\Pages\Statistic\VppStatisticController as Stat;

    $stRoute = 'pages.statistic.vpp.';
    $stActiveTab = in_array(request()->query('tab'), Stat::TABS, true) ? request()->query('tab') : 'transfer';
    $stPeriodText = $stDate($period['from']) . ' - ' . $stDate($period['to']);
@endphp

<div class="content-wrapper">
    <div class="md-page">
        <div class="card md-card">
            <div class="card-body">

                {{-- ============ BỘ LỌC ============ --}}
                <form method="GET" action="{{ route($stRoute . 'list') }}" class="st-filter" id="stFilterForm">
                    <input type="hidden" name="tab" value="{{ $stActiveTab }}">

                    <div class="st-field">
                        <label for="stFrom">Từ ngày</label>
                        <input type="date" id="stFrom" name="from_date" class="form-control form-control-sm" value="{{ $period['from'] }}">
                    </div>
                    <div class="st-field">
                        <label for="stTo">Đến ngày</label>
                        <input type="date" id="stTo" name="to_date" class="form-control form-control-sm" value="{{ $period['to'] }}">
                    </div>
                    <div class="st-field st-field-object">
                        <label for="stDepartment">Bộ phận</label>
                        <select id="stDepartment" name="department" class="form-control form-control-sm">
                            <option value="">-- Tất cả bộ phận --</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ $departmentFilter === (string) $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm st-apply">
                        <i class="fas fa-filter mr-1"></i> Lọc
                    </button>

                    {{-- Bấm mốc nhanh là điền sẵn hai ô ngày rồi gửi luôn --}}
                    <div class="st-quick">
                        @foreach ($presets as $preset)
                            @php
                                $pf = $preset['from']->format('Y-m-d');
                                $pt = $preset['to']->format('Y-m-d');
                            @endphp
                            <button type="button" class="st-chip {{ $pf === $period['from'] && $pt === $period['to'] ? 'is-active' : '' }}"
                                data-from="{{ $pf }}" data-to="{{ $pt }}">{{ $preset['label'] }}</button>
                        @endforeach
                    </div>
                </form>

                {{-- ============ TAB ============ --}}
                <div class="st-tabs">
                    <button type="button" class="st-tab {{ $stActiveTab === 'transfer' ? 'is-active' : '' }}" data-tab="transfer">
                        <i class="fas fa-right-left mr-1"></i> Đề nghị liên phòng ban
                        <span class="st-count">{{ count($transfer['items']) }}</span>
                    </button>
                    <button type="button" class="st-tab {{ $stActiveTab === 'usage' ? 'is-active' : '' }}" data-tab="usage">
                        <i class="fas fa-book mr-1"></i> Sử dụng
                        <span class="st-count">{{ count($usage['items']) }}</span>
                    </button>
                </div>

                {{-- ============ ĐỀ NGHỊ LIÊN PHÒNG BAN ============ --}}
                <div class="st-pane {{ $stActiveTab === 'transfer' ? 'is-active' : '' }}" data-pane="transfer">
                    @include('pages.statistic.Vpp.matrix', [
                        'matrix' => $transfer,
                        'metrics' => ['requested' => 'SL ĐN', 'received' => 'SL Nhận'],
                        'emptyText' => 'Không có đề nghị VPP liên phòng ban nào được gửi trong kỳ ' . $stPeriodText . '.',
                    ])
                </div>

                {{-- ============ SỬ DỤNG ============ --}}
                <div class="st-pane {{ $stActiveTab === 'usage' ? 'is-active' : '' }}" data-pane="usage">
                    @include('pages.statistic.Vpp.matrix', [
                        'matrix' => $usage,
                        'metrics' => ['amount' => 'SL Sử Dụng'],
                        'emptyText' => 'Không có lần sử dụng VPP nào trong kỳ ' . $stPeriodText . '.',
                    ])
                </div>

            </div>
        </div>
    </div>
</div>

@include('pages.statistic.shared.style')

<style>
    /* ---------- Bảng ma trận VPP x bộ phận ---------- */
    .st-matrix-wrap {
        overflow-x: auto;
        border: 1px solid #dbe6f2;
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-sm);
    }

    .st-matrix {
        width: max-content;
        min-width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .st-matrix th,
    .st-matrix td {
        vertical-align: middle;
        white-space: nowrap;
    }

    .st-matrix thead th {
        background: var(--primary-soft);
        color: var(--primary);
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .st-matrix td {
        min-width: 70px;
    }

    .st-matrix .st-dept {
        min-width: 140px;
        cursor: help;
    }

    .st-matrix .st-dept,
    .st-matrix .st-dept-start {
        border-left: 2px solid var(--primary-lighter);
    }

    .st-matrix .st-sub {
        font-size: 0.68rem;
    }

    .st-matrix tbody tr:hover td {
        background: var(--primary-soft);
    }

    .st-matrix .st-total {
        background: rgba(var(--primary-rgb), 0.08);
        color: var(--primary-dark);
    }

    .st-matrix thead .st-total {
        background: rgba(var(--primary-rgb), 0.16);
        color: var(--primary-dark);
    }

    /* STT / VPP / ĐVT đứng yên khi cuộn ngang qua các bộ phận */
    .st-matrix .st-fix {
        position: sticky;
        z-index: 2;
        background: #fff;
    }

    .st-matrix thead .st-fix {
        z-index: 3;
        background: var(--primary-soft);
    }

    .st-matrix .st-fix-1 {
        left: 0;
        width: 50px;
        min-width: 50px;
    }

    .st-matrix .st-fix-2 {
        left: 50px;
        width: 280px;
        min-width: 280px;
        max-width: 280px;
        white-space: normal;
    }

    .st-matrix .st-fix-3 {
        left: 330px;
        width: 80px;
        min-width: 80px;
        box-shadow: 2px 0 4px rgba(15, 23, 42, 0.08);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var $form = $('#stFilterForm');

        /* ---------- Mốc nhanh: điền hai ô ngày rồi lọc luôn ---------- */
        $('.st-chip').on('click', function() {
            $('#stFrom').val($(this).data('from'));
            $('#stTo').val($(this).data('to'));
            $form.trigger('submit');
        });

        /* ---------- Tab: nhớ tab đang mở qua ô ẩn để lọc xong vẫn ở tab đó ---------- */
        $('.st-tab').on('click', function() {
            var tab = $(this).data('tab');

            $('.st-tab').removeClass('is-active').filter(this).addClass('is-active');
            $('.st-pane').removeClass('is-active').filter('[data-pane="' + tab + '"]').addClass('is-active');
            $form.find('[name="tab"]').val(tab);
        });

        /* ---------- Ô chọn Bộ phận: gõ để tìm ---------- */
        $('#stDepartment').select2({
            theme: 'bootstrap4',
            width: '100%',
            allowClear: true,
            placeholder: '-- Tất cả bộ phận --',
            language: { noResults: function() { return 'Không có bộ phận phù hợp'; } }
        });
    });
</script>
