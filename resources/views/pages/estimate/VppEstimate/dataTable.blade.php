@include('pages.estimate.shared.assets')

<div class="content-wrapper">
    <div class="md-page">

        <div class="card md-card">
            <div class="card-body">

                <div class="md-toolbar">
                    @if ($tabAllowed['list'] && user_can('estimate_vpp_create'))
                        @if ($canCreateHere)
                            {{-- Lập từ tổng hợp đề nghị: tick chọn VPP ở tab "Tổng hợp đề nghị" (summaryTable) --}}
                            <button type="button" class="btn btn-outline-primary btn-md-create">
                                <i class="fas fa-plus mr-1"></i> Lập phiếu mua hàng
                            </button>
                        @else
                            {{-- Mua hàng VPP chỉ phòng Hành Chính (bộ phận mua hàng VPP) lập --}}
                            <button type="button" class="btn btn-primary" disabled>
                                <i class="fas fa-plus mr-1"></i> Lập phiếu mua hàng
                            </button>
                            <span class="text-muted small ml-2"><i class="fas fa-lock mr-1"></i>{{ $isStoreHere ? 'Phòng Hành Chính lập phiếu mua hàng VPP; kho kiểm tra tồn và xác nhận hoàn thành' : 'Chỉ phòng Hành Chính lập phiếu mua hàng VPP' }}</span>
                        @endif
                    @endif
                </div>

                <ul class="nav nav-tabs mb-3" id="estimateTabs" role="tablist">
                    @if ($tabAllowed['list'])
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'list' ? 'active' : '' }}" id="list-tab" data-toggle="tab" href="#list" role="tab">
                                Danh sách phiếu
                                @if ($isStoreHere && ($estStoreWaiting = $datas->filter(fn ($row) => $row->store_check_status === 'pending' && in_array($row->app_status, ['draft', 'rejected']))->count()))
                                    <span class="badge badge-warning" title="Phiếu chờ kho kiểm tra tồn">{{ $estStoreWaiting }}</span>
                                @endif
                            </a>
                        </li>
                    @endif
                    @if ($tabAllowed['watchlist'])
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'watchlist' ? 'active' : '' }}" id="watchlist-tab" data-toggle="tab" href="#watchlist" role="tab">
                                {{-- Khoá tab 'watchlist' giữ quyền con của tab "Danh sách VPP cần mua hàng" cũ (thay 17/12/2026) --}}
                                <i class="fas fa-layer-group mr-1"></i> Tổng hợp đề nghị
                                <span class="badge badge-warning" title="VPP cần mua trong khoảng ngày duyệt đang lọc">{{ $summary['buyCount'] }}</span>
                            </a>
                        </li>
                    @endif
                    @if (($approvedLists ?? null) !== null)
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'approved' ? 'active' : '' }}" id="approved-tab" data-toggle="tab" href="#approved" role="tab">
                                Đơn mua hàng đã được phê duyệt <span class="badge badge-success">{{ $approvedLists->count() }}</span>
                                @if ($approvedWaiting = $approvedLists->where('reception_status', 'waiting')->count())<span class="badge badge-warning" title="Phiếu vừa duyệt chờ tiếp nhận">{{ $approvedWaiting }}</span>@endif
                                @if ($approvedPendingCancel = $approvedLists->sum('pending_cancel_count'))<span class="badge badge-danger" title="Mục phòng đề nghị xin huỷ, chờ bộ phận mua hàng xác nhận">{{ $approvedPendingCancel }}</span>@endif
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="tab-content" id="estimateTabsContent">
                    @if ($tabAllowed['list'])
                    <div class="tab-pane fade {{ $activeTab === 'list' ? 'show active' : '' }}" id="list" role="tabpanel">
                        <div class="table-responsive">
                            <table id="mdTable" class="table table-bordered table-hover w-100">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 55px">STT</th>
                                <th style="width: 150px">Bộ Phận</th>
                                <th style="width: 140px">Mã Phiếu</th>
                                <th class="text-center" style="width: 100px">Kỳ Mua Hàng</th>
                                <th class="text-center" style="width: 95px">VPP</th>
                                <th style="width: 130px">Trạng Thái</th>
                                <th class="text-center" style="width: 150px">Tình Trạng</th>
                                <th style="width: 330px">Theo Dõi Trình Ký</th>
                                <th style="width: 130px">Người Lập</th>
                                <th class="text-center" style="width: 190px">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($datas as $row)
                                @php
                                    // Phiếu của phòng đang chọn (Hành Chính); HC-Kho VPP chỉ mở chi tiết để kiểm tra / nhận hàng
                                    $estOwn = (int) $row->department_id === (int) (session('user')['selected_department_id'] ?? 0);
                                    $estCheck = $row->store_check_status;
                                    $estEditable = $estOwn && in_array($row->app_status, ['draft', 'rejected']) && $row->status_id == 1 && $estCheck !== 'pending';
                                    $estStoreTodo = ! $estOwn && $estCheck === 'pending' && in_array($row->app_status, ['draft', 'rejected']);
                                    $estReception = $row->reception_status;
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="est-code">{{ $row->department_short_name }}</span>
                                    </td>
                                    <td>
                                        <span class="est-code">{{ $row->code }}</span>
                                        @if ($row->note)
                                            <div class="md-sub">
                                                <span class="md-note" title="{{ $row->note }}">{{ $row->note }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="est-period">{{ str_pad($row->month, 2, '0', STR_PAD_LEFT) }}/{{ $row->year }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="md-tag">{{ $itemCounts[$row->id] ?? 0 }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $estStatusClass = match ($row->app_status) {
                                                'approved' => 'approved',
                                                'rejected' => 'rejected',
                                                'cancelled' => 'rejected',
                                                default => 'pending',
                                            };
                                        @endphp
                                        <span class="md-badge {{ $estStatusClass }}">
                                            {{ $appStatuses[$row->app_status] ?? $row->app_status }}
                                        </span>
                                        @if ($estCheck && in_array($row->app_status, ['draft', 'rejected']))
                                            <div class="mt-1">
                                                <span class="md-badge {{ $estCheck === 'checked' ? 'approved' : 'pending' }}" title="{{ $estCheck === 'checked' ? 'Kho kiểm tra: ' . $row->store_checked_by : 'Gửi kho: ' . $row->store_check_sent_by }}">
                                                    <i class="fas fa-warehouse mr-1"></i>{{ $storeCheckLabels[$estCheck] ?? $estCheck }}
                                                </span>
                                            </div>
                                        @endif
                                        @if ($row->app_status === 'rejected' && $row->reject_reason)
                                            <div class="md-sub">
                                                <span class="md-note" title="{{ $row->reject_reason }}">
                                                    {{ $row->reject_reason }}
                                                </span>
                                            </div>
                                        @endif
                                        @if ($row->app_status === 'cancelled' && $row->cancel_reason)
                                            <div class="md-sub text-danger mt-1">
                                                <i class="fas fa-times-circle mr-1"></i>
                                                <span class="md-note" title="{{ $row->cancel_reason }}">
                                                    {{ $row->cancel_reason }}
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    @php $estApOrder = $row->approved_status ? ['waiting' => 0, 'progress' => 1, 'completed' => 2, 'cancelled' => 3][$row->approved_status['key']] : 9; @endphp
                                    <td class="text-center" data-order="{{ $estApOrder }}">
                                        @include('pages.estimate.shared.approvedStatusBadge', ['apStatus' => $row->approved_status])
                                    </td>
                                    <td>
                                        @include('pages.estimate.shared.signFlow', ['row' => $row, 'signs' => $signRows->get($row->id, collect())])
                                    </td>
                                    <td class="md-sub">
                                        {{ $row->updated_by ?: $row->created_by ?: '—' }}
                                        <br><small>{{ $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d/m/Y') : '' }}</small>
                                    </td>
                                    <td>
                                        <div class="md-actions">
                                            @php $estHighlight = ($row->app_status === 'pending_sign' && $row->can_sign) || $estStoreTodo; @endphp
                                            <a href="{{ route($estRoute . 'detail', ['id' => $row->id]) }}"
                                                class="btn btn-sm {{ $estHighlight ? 'btn-success' : 'btn-primary' }}" title="{{ $estStoreTodo ? 'Xem chi tiết và kiểm tra tồn kho' : ($row->app_status === 'pending_sign' && $row->can_sign ? 'Xem chi tiết và ký duyệt' : 'Xem chi tiết VPP mua hàng') }}">
                                                <i class="fas fa-list-ul"></i>
                                            </a>

                                            <button type="button" class="btn btn-sm btn-info btn-est-history"
                                                title="Theo dõi trình ký"
                                                data-url="{{ route($estRoute . 'history', ['id' => $row->id]) }}"
                                                data-title="Phiếu {{ $row->code }}">
                                                <i class="fas fa-route"></i>
                                            </button>

                                            @if ($estEditable && user_can('estimate_vpp_update'))
                                                <button type="button" class="btn btn-sm btn-warning btn-md-edit" title="Sửa"
                                                    data-row="{{ json_encode([
                                                        'id' => $row->id,
                                                        'month' => $row->month,
                                                        'year' => $row->year,
                                                        'note' => $row->note,
                                                    ]) }}">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                @if ($estCheck === 'checked')
                                                    <button type="button" class="btn btn-sm btn-success btn-est-submit" title="Trình ký"
                                                        data-id="{{ $row->id }}" data-code="{{ $row->code }}">
                                                        <i class="fas fa-paper-plane"></i>
                                                    </button>
                                                @else
                                                    {{-- Chưa trình ký được: kho phải kiểm tra tồn trước --}}
                                                    <form class="form-md-confirm d-inline" action="{{ route($estRoute . 'sendStoreCheck') }}" method="POST"
                                                        data-title="Gửi kho kiểm tra phiếu {{ $row->code }}?"
                                                        data-text="HC-Kho VPP sẽ kiểm tra, sửa số lượng theo tồn kho. Trong lúc chờ kho, phiếu không sửa được.">
                                                        @csrf
                                                        <input type="hidden" name="id" value="{{ $row->id }}">
                                                        <button type="submit" class="btn btn-sm btn-success" title="Gửi kho kiểm tra">
                                                            <i class="fas fa-warehouse"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif


                                            @if ($estEditable && user_can('estimate_vpp_delete'))
                                                <form class="form-md-confirm-cancel d-inline" action="{{ route($estRoute . 'destroy') }}"
                                                    method="POST"
                                                    data-title="Huỷ phiếu mua hàng {{ $row->code }}?"
                                                    data-text="Hành động này sẽ huỷ phiếu. Bạn cần nhập lý do huỷ."
                                                    data-danger="1">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $row->id }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Huỷ phiếu">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                        </div>
                    </div>
                    @endif
                    @if ($tabAllowed['watchlist'])
                        <div class="tab-pane fade {{ $activeTab === 'watchlist' ? 'show active' : '' }}" id="watchlist" role="tabpanel">
                            @include('pages.estimate.VppEstimate.summaryTable', ['vsSummary' => $summary])
                        </div>
                    @endif
                    @if (($approvedLists ?? null) !== null)
                        <div class="tab-pane fade {{ $activeTab === 'approved' ? 'show active' : '' }}" id="approved" role="tabpanel">
                            @include('pages.estimate.shared.approvedListsPane', [
                                'lists' => $approvedLists,
                                'signRows' => $approvedSignRows,
                                'itemCounts' => $approvedItemCounts,
                                'itemLabel' => 'VPP',
                            ])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Bảng dùng chung sắp theo cột 1, riêng dự trù cần xem kỳ gần nhất trước
        if ($('#mdTable').length) {
            $('#mdTable').DataTable().order([2, 'desc']).draw();
        }
    });
</script>
