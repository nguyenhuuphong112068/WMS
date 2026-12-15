<div class="content-wrapper">
    <div class="card">

        <div class="card-header mt-4">
            {{-- <h3 class="card-title">Ghi Chú Nếu Có</h3> --}}

        </div>

        <!-- /.card-Body -->
        <div class="card-body">

            @perm('user_create')
                <button class="btn btn-success btn-create mb-2" data-toggle="modal" data-target="#createModal"
                    style="width: 155px">
                    <i class="fas fa-plus"></i> Thêm
                </button>
            @endperm

            @perm('user_view')
                <a href="{{ route('pages.user.user.print') }}" target="_blank" class="btn btn-primary mb-2 ml-1"
                    title="In danh sách user kèm cấp độ theo QA-SOP-081 (biểu mẫu QA/F/067)">
                    <i class="fas fa-print"></i> In danh sách
                </a>
            @endperm

            <table id="example1" class="table table-bordered table-striped">

                <thead>

                    <tr>
                        <th>STT</th>
                        <th>Tên Đăng Nhập</th>
                        <th>Nhóm Người Dùng</th>
                        <th>Tên Người Dùng</th>
                        <th>Phòng Ban</th>
                        <th>Công Ty</th>
                        <th>Mail</th>
                        <th>Người Tạo</th>
                        <th>Ngày Tạo</th>
                        <th>Quyền Riêng</th>
                        <th>Reset Pass</th>
                        <th>Edit</th>
                        <th>DeActive</th>
                    </tr>
                </thead>
                <tbody>

                    @foreach ($datas as $data)
                        <tr>
                            <td>{{ $loop->iteration }} </td>
                            <td>{{ $data->userName }}</td>
                            <td>{{ $data->role_names }}</td>
                            <td>{{ $data->fullName }}</td>
                            <td>{{ $data->deparment }}</td>
                            <td>{{ $data->company_short ?? $data->company_name }}</td>
                            <td>{{ $data->mail }}</td>
                            <td>{{ $data->prepareBy }}</td>
                            <td>{{ \Carbon\Carbon::parse($data->created_at)->format('d/m/Y') }}</td>

                            <td class="text-center align-middle">
                                @perm('userPermission_manage')
                                    <button type="button" class="btn btn-primary btn-user-permission"
                                        title="Cấp quyền riêng ngoài nhóm quyền" data-id="{{ $data->id }}"
                                        data-fullname="{{ $data->fullName }}" data-toggle="modal"
                                        data-target="#UserPermissionModal">
                                        <i class="fas fa-user-shield"></i>
                                    </button>
                                @endperm
                            </td>

                            <td class="text-center align-middle">
                                @perm('user_resetPassword')
                                    <button type="button" class="btn btn-secondary btn-reset-pass"
                                        title="Reset mật khẩu tạm - buộc user đổi ở lần đăng nhập kế tiếp"
                                        data-id="{{ $data->id }}" data-username="{{ $data->userName }}"
                                        data-toggle="modal" data-target="#ResetPassModal">
                                        <i class="fas fa-key"></i>
                                    </button>
                                @endperm
                            </td>

                            <td class="text-center align-middle">
                                @perm('user_update')
                                    <button type="button" class="btn btn-warning btn-edit" data-id="{{ $data->id }}"
                                        data-username="{{ $data->userName }}" data-usergroup='@json($data->role_ids)'
                                        data-fullname="{{ $data->fullName }}" data-deparment_id="{{ $data->deparment_id }}"
                                        data-group_ids='@json($data->group_ids)'
                                        data-role_dept_map='@json($data->role_dept_map)'
                                        data-mail="{{ $data->mail }}"
                                        data-toggle="modal" data-target="#UpdateModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endperm
                            </td>


                            <td class="text-center align-middle">

                                @perm('user_deActive')
                                    <form class="form-deActive"
                                        action="{{ route('pages.user.user.deActive', ['id' => $data->id]) }}"
                                        method="post">
                                        @csrf
                                        <button type="submit" class="btn btn-danger" data-name="{{ $data->userName }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endperm

                            </td>
                        </tr>
                    @endforeach

                </tbody>
            </table>
        </div>
        <!-- /.card-body -->
    </div>
    <!-- /.content -->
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
            timer: 2000, // tự đóng sau 2 giây
            showConfirmButton: false
        });
    </script>
@endif

<script>
    // Danh sách tổ kèm phòng ban - để lọc tổ theo phòng ban đã chọn
    window.ALL_GROUPS = @json($groups);

    // Phòng ban kèm công ty - để lọc phạm vi phòng ban của từng quyền theo công ty
    window.ROLE_DEPTS = @json($allDepartments);

    // Dựng lại ô phòng ban của 1 hàng phạm vi: chỉ phòng thuộc công ty đang chọn (không chọn = mọi công ty)
    function buildRoleDeptOptions($row, keep) {
        var $dept = $row.find('select.select2-roledept');
        var companies = ($row.find('select.select2-rolecompany').val() || []).map(String);
        keep = (keep || $dept.val() || []).map(String);

        // Gom theo công ty (optgroup) - hai công ty có phòng trùng tên
        $dept.empty();
        var groups = {};
        (window.ROLE_DEPTS || []).forEach(function(d) {
            var id = String(d.id);
            var selected = keep.indexOf(id) !== -1;
            if (companies.length && companies.indexOf(String(d.company_id)) === -1 && !selected) return;
            var key = String(d.company_id || 0);
            if (!groups[key]) {
                groups[key] = $('<optgroup>').attr('label', d.company_name || 'Chưa gán công ty');
                $dept.append(groups[key]);
            }
            var label = d.name + (d.shortName ? ' (' + d.shortName + ')' : '');
            groups[key].append(new Option(label, id, selected, selected));
        });
        $dept.trigger('change.select2');
    }

    // Ô công ty = hợp các công ty đang chọn với công ty của các phòng ban đã chọn
    function syncRoleCompanies($row, reset, deptIds) {
        var $comp = $row.find('select.select2-rolecompany');
        deptIds = (deptIds || $row.find('select.select2-roledept').val() || []).map(String);
        var comps = reset ? [] : ($comp.val() || []).map(String);
        (window.ROLE_DEPTS || []).forEach(function(d) {
            if (deptIds.indexOf(String(d.id)) === -1 || !d.company_id) return;
            if (comps.indexOf(String(d.company_id)) === -1) comps.push(String(d.company_id));
        });
        $comp.val(comps).trigger('change.select2');
    }

    // Nạp phạm vi phòng ban cho 1 hàng (mở modal Sửa / mở modal Thêm)
    function setRoleDeptRow($row, deptIds) {
        deptIds = (deptIds || []).map(String);
        syncRoleCompanies($row, true, deptIds);
        buildRoleDeptOptions($row, deptIds);
    }

    // Dựng lại danh sách tổ theo phòng ban đang chọn trong 1 modal.
    // Không chọn phòng ban -> khoá ô chọn tổ.
    function buildGroupOptions(modal, presetIds) {
        var $dept = modal.find('select[name="deparment"]');
        var $grp = modal.find('select[name="group_id[]"]');
        var deptId = $dept.find('option:selected').data('id');

        // Giá trị cần giữ lại: ưu tiên preset truyền vào, sau đó là lựa chọn hiện tại,
        // cuối cùng là data-preset (dùng khi form bị lỗi validate và mở lại).
        var keep = presetIds;
        if (!keep) {
            keep = $grp.val();
        }
        if ((!keep || !keep.length) && $grp.data('preset') && $grp.data('preset').length) {
            keep = $grp.data('preset');
            $grp.removeData('preset').removeAttr('data-preset');
        }
        keep = (keep || []).map(String);

        $grp.empty();

        if (!deptId) {
            $grp.prop('disabled', true).trigger('change');
            return;
        }

        $grp.prop('disabled', false);
        (window.ALL_GROUPS || []).forEach(function(g) {
            if (String(g.department_id) !== String(deptId)) return;
            var selected = keep.indexOf(String(g.id)) !== -1;
            $grp.append(new Option(g.name, g.id, selected, selected));
        });
        $grp.trigger('change');
    }

    $(document).ready(function() {
        document.body.style.overflowY = "auto";

        // Khởi tạo Select2 cho các modal
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
        $('.select2-group').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
        $('.select2-roledept').each(function() {
            $(this).select2({
                theme: 'bootstrap4',
                width: '100%',
                dropdownParent: $(this).closest('.modal')
            });
        });
        $('.select2-rolecompany').each(function() {
            $(this).select2({
                theme: 'bootstrap4',
                width: '100%',
                dropdownParent: $(this).closest('.modal')
            });
        });

        // Hàng phạm vi lúc tải trang (old input khi lỗi validate): suy công ty từ phòng ban
        $('.role-dept-row').each(function() {
            setRoleDeptRow($(this), $(this).find('select.select2-roledept').val());
        });

        // Chọn công ty -> chỉ lọc danh sách phòng ban (người dùng tự chọn từng phòng);
        // bỏ công ty -> bỏ các phòng ban đã chọn của công ty đó
        $(document).on('select2:select select2:unselect', 'select.select2-rolecompany', function(e) {
            var $row = $(this).closest('.role-dept-row');
            var compId = String(e.params.data.id);
            var keep = ($row.find('select.select2-roledept').val() || []).map(String);
            if (e.type === 'select2:unselect') {
                (window.ROLE_DEPTS || []).forEach(function(d) {
                    if (String(d.company_id) !== compId) return;
                    var idx = keep.indexOf(String(d.id));
                    if (idx !== -1) keep.splice(idx, 1);
                });
            }
            buildRoleDeptOptions($row, keep);
        });

        // Chọn phòng ban -> bổ sung công ty của phòng đó vào ô công ty
        $(document).on('select2:select', 'select.select2-roledept', function() {
            syncRoleCompanies($(this).closest('.role-dept-row'), false);
        });

        // Hiện hàng "phạm vi phòng ban" của đúng các role đang được chọn
        function syncRoleDeptRows($modal) {
            var selected = ($modal.find('select[name="userGroup[]"]').val() || []).map(String);
            $modal.find('.role-dept-row').each(function() {
                var show = selected.indexOf(String($(this).data('role'))) !== -1;
                $(this).toggleClass('d-none', !show);
            });
        }
        window.syncRoleDeptRows = syncRoleDeptRows;

        $(document).on('change', '#createModal select[name="userGroup[]"]', function() {
            syncRoleDeptRows($('#createModal'));
        });
        $(document).on('change', '#UpdateModal select[name="userGroup[]"]', function() {
            syncRoleDeptRows($('#UpdateModal'));
        });

        // Mở modal Thêm: xoá sạch phạm vi phòng ban của lần trước
        $('#createModal').on('show.bs.modal', function() {
            $(this).find('.role-dept-row').each(function() {
                setRoleDeptRow($(this), []);
            });
            syncRoleDeptRows($(this));
        });

        // Lọc lại danh sách tổ mỗi khi đổi phòng ban
        $(document).on('change', '#createModal select[name="deparment"], #UpdateModal select[name="deparment"]',
            function() {
                buildGroupOptions($(this).closest('.modal'));
            });

        // Mở modal: dựng lại danh sách tổ theo phòng ban (giữ old input khi lỗi validate)
        $('#createModal, #UpdateModal').on('shown.bs.modal', function() {
            buildGroupOptions($(this));
        });

        // Gắn sự kiện kiểu uỷ quyền: dòng ở trang khác của DataTables và dòng con (Responsive thu cột Edit
        // vào nút +) không có sẵn trong DOM lúc tải trang nên .click() trực tiếp không bắt được
        $(document).on('click', '.btn-edit', function() {
            const button = $(this);
            const modal = $('#UpdateModal');
            // Gán dữ liệu vào input
            modal.find('input[name="id"]').val(button.data('id'));
            modal.find('input[name="userName"]').val(button.data('username'));

            // Gán mảng role IDs và trigger change cho Select2
            var roleIds = button.data('usergroup');
            modal.find('select[name="userGroup[]"]').val(roleIds).trigger('change');

            // Nạp phạm vi phòng ban của từng role rồi hiện đúng các hàng
            var roleDeptMap = button.data('role_dept_map') || {};
            modal.find('.role-dept-row').each(function() {
                var rid = String($(this).data('role'));
                setRoleDeptRow($(this), roleDeptMap[rid] || []);
            });
            if (window.syncRoleDeptRows) window.syncRoleDeptRows(modal);

            modal.find('input[name="fullName"]').val(button.data('fullname'));
            modal.find('select[name="deparment"]').val(button.data('deparment_id'));
            modal.find('input[name="mail"]').val(button.data('mail'));

            // Tổ: dựng theo phòng ban của user rồi chọn sẵn các tổ hiện có
            var groupIds = (button.data('group_ids') || []).map(String);
            buildGroupOptions(modal, groupIds);
        });

        // Mở modal reset mật khẩu: nạp id + tên đăng nhập của dòng đang chọn
        $(document).on('click', '.btn-reset-pass', function() {
            const button = $(this);
            const modal = $('#ResetPassModal');
            modal.find('input[name="id"]').val(button.data('id'));
            modal.find('#resetPassUserName').text(button.data('username'));
            modal.find('#resetNewPassword, #resetConfirmPassword').val('');
        });

        $(document).on('submit', '.form-deActive', function(e) {
            e.preventDefault();
            const form = this;
            const name = $(form).find('button[type="submit"]').data('name');


            Swal.fire({
                title: 'Bạn chắc chắn muốn vô hiệu?',
                text: `User: ${name}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Đồng ý',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        // Toggle Password Visibility
        $(document).on('click', '.toggle-password', function() {
            var target = $(this).data('target');
            var input = $(target);
            var icon = $(this).find('i');

            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

    });
</script>
