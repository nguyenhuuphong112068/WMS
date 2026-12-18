<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
<div class="content-wrapper">
    <div class="card">

        <div class="card-body">
            @perm(md_perm('department', 'create'))
                <button class="btn btn-success btn-create mb-2" data-toggle="modal" data-target="#createModal"
                    style="width: 155px">
                    <i class="fas fa-plus"></i> Thêm mới
                </button>
            @endperm

            <table id="data_table_department" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Công Ty</th>
                        <th>Mã Bộ Phận</th>
                        <th>Tên Viết Tắt</th>
                        <th>Tên Phòng Ban</th>
                        <th data-history-key="Phòng ban chung">Phân Loại</th>
                        <th>Trạng Thái</th>
                        <th>Người Tạo</th>
                        <th>Ngày Tạo</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($datas as $data)
                        <tr>
                            <td>{{ $loop->iteration }} </td>
                            <td>{{ $data->company_name ?? '—' }}</td>
                            <td class="text-center">{{ str_pad((string) $data->id, 2, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $data->shortName }}</td>
                            <td>{{ $data->name }}</td>
                            <td class="text-center">
                                @if ($data->is_general)
                                    <span class="badge badge-info">Nghiệp vụ</span>
                                @else
                                    <span class="badge badge-secondary">Chung</span>
                                @endif
                                @if ($data->purchasing_key)
                                    <span class="badge badge-warning" title="Bộ phận mua hàng - tiếp nhận mua hàng / đề nghị cấp phát VPP đến HC của mọi công ty">
                                        <i class="fas fa-cart-shopping mr-1"></i>{{ \App\Support\MaterialClassification::purchasingLabel($data->purchasing_key) }}
                                    </span>
                                @endif
                                @if ($data->is_vpp_store ?? 0)
                                    <span class="badge badge-primary" title="Giữ kho VPP - được Nhập VPP, lập mua hàng VPP, nhận đề nghị cấp phát VPP">
                                        <i class="fas fa-warehouse mr-1"></i>Kho VPP
                                    </span>
                                @endif
                                @if ($data->is_label_print ?? 0)
                                    <span class="badge badge-success" title="In nhãn - in nhãn ở mọi module, cấp phát vật tư phải quét mã xác nhận">
                                        <i class="fas fa-qrcode mr-1"></i>In nhãn
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($data->isActive)
                                    <span class="badge badge-success">Hoạt động</span>
                                @else
                                    <span class="badge badge-danger">Tạm ngưng</span>
                                @endif
                            </td>
                            <td>{{ $data->prepareBy ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($data->created_at)->format('d/m/Y') }}</td>
                            <td class="text-center align-middle">
                                <span class="md-btn-wrap">
                                    @perm(md_perm('department', 'update'))
                                        <button type="button" class="btn btn-warning btn-edit mb-1"
                                            data-id="{{ $data->id }}" data-shortname="{{ $data->shortName }}"
                                            data-name="{{ $data->name }}" data-company_id="{{ $data->company_id }}"
                                            data-is_general="{{ $data->is_general }}" data-purchasing_key="{{ $data->purchasing_key }}" data-is_vpp_store="{{ $data->is_vpp_store ?? 0 }}" data-is_label_print="{{ $data->is_label_print ?? 0 }}"
                                            data-toggle="modal" data-target="#updateModal">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    @endperm

                                    {{-- Badge số lần thay đổi, bấm vào để xem lịch sử --}}
                                    @include('pages.materData.shared.historyBadge', [
                                        'count' => $historyCounts[$data->id] ?? 0,
                                        'url' => route('pages.materData.department.history', ['id' => $data->id]),
                                        'title' => $data->name,
                                    ])
                                </span>

                                @perm(md_perm('department', 'deActive'))
                                    <form class="form-deActive d-inline"
                                        action="{{ route('pages.materData.department.deActive') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $data->id }}">
                                        <input type="hidden" name="active" value="{{ $data->isActive }}">
                                        <button type="submit"
                                            class="btn btn-{{ $data->isActive ? 'danger' : 'success' }} btn-deactive-confirm"
                                            data-name="{{ $data->name }}" data-active="{{ $data->isActive }}">
                                            <i class="fas fa-{{ $data->isActive ? 'lock' : 'unlock' }}"></i>
                                        </button>
                                    </form>
                                @endperm
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>

@if (session('success'))
    <script>
        Swal.fire({
            title: 'Thành công!',
            text: '{{ session('success') }}',
            icon: 'success',
            timer: 1500,
            showConfirmButton: false
        });
    </script>
@endif

<script>
    $(document).ready(function() {
        document.body.style.overflowY = "auto";
        // Gắn qua document: dòng bảng được nạp lại sau khi lưu ngầm (layout/softSubmit)
        $(document).on('click', '.btn-edit', function() {
            const button = $(this);
            const modal = $('#updateModal');

            modal.find('#update_id').val(button.data('id'));
            modal.find('#update_company_id').val(button.data('company_id'));
            modal.find('#update_shortName').val(button.data('shortname'));
            modal.find('#update_name').val(button.data('name'));
            modal.find('#update_is_common').prop('checked', !button.data('is_general'));
            modal.find('#update_purchasing_key').val(button.data('purchasing_key') || '');
            modal.find('#update_is_vpp_store').prop('checked', Number(button.data('is_vpp_store')) === 1);
            modal.find('#update_is_label_print').prop('checked', Number(button.data('is_label_print')) === 1);
            modal.find('[name="change_reason"]').val('');
        });

        $(document).on('submit', '.form-deActive', function(e) {
            e.preventDefault();
            const form = this;
            const name = $(form).find('button').data('name');
            const active = $(form).find('button').data('active');
            const actionText = active ? 'vô hiệu hóa' : 'kích hoạt';

            Swal.fire({
                title: `Xác nhận ${actionText}?`,
                text: `Bạn có chắc chắn muốn ${actionText} phòng ban: ${name}?`,
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Lý do điều chỉnh',
                inputPlaceholder: 'Nêu rõ lý do khoá / mở khoá bản ghi này',
                inputAttributes: {
                    maxlength: '500'
                },
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Đồng ý',
                cancelButtonText: 'Hủy',
                preConfirm: (reason) => {
                    if (!reason || !reason.trim()) {
                        Swal.showValidationMessage('Vui lòng nhập lý do điều chỉnh');
                    }
                    return reason;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $(form).find('input[name="change_reason"]').remove();
                    const rs = document.createElement('input');
                    rs.type = 'hidden';
                    rs.name = 'change_reason';
                    rs.value = result.value || '';
                    form.appendChild(rs);
                    form.submit();
                }
            });
        });

        $('#data_table_department').DataTable({
            paging: true,
            lengthChange: true,
            searching: true,
            ordering: true,
            info: true,
            autoWidth: false,
            pageLength: 25,
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "Tất cả"]
            ],
            language: {
                search: "Tìm kiếm:",
                lengthMenu: "Hiển thị _MENU_ dòng",
                info: "Hiển thị _START_–_END_ / _TOTAL_ dòng",
                paginate: {
                    previous: "Trước",
                    next: "Sau"
                }
            }
        });
    });
</script>
