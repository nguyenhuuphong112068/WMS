{{-- Nút in nhãn ở cột Thao Tác (chỉ phòng bật "In nhãn" - App\Support\LabelPrint) tab Sổ Cấp Phát: nhãn cấp phát / cách ly chờ quyết định
     (nhãn loại bỏ chờ huỷ in ở tab Cách ly - Loại bỏ - Huỷ › Đã loại bỏ - chờ huỷ).
     Cần $row, $expRoute, $meCanLabel, $lblTitle. --}}
@if (! \App\Support\LabelPrint::enabled())
    {{-- Phòng không bật "In nhãn" (Dữ Liệu Gốc > Phòng Ban): không in nhãn --}}
@elseif ($meCanLabel)
    <a class="btn btn-sm btn-outline-secondary" target="_blank" title="{{ $lblTitle }}"
        href="{{ route($expRoute . 'label', ['id' => $row->id]) }}">
        <i class="fas fa-qrcode"></i>
    </a>
@else
    <button type="button" class="btn btn-sm btn-outline-secondary" disabled
        title="Cần quyền In Nhãn Cấp Phát Vật Tư">
        <i class="fas fa-qrcode"></i>
    </button>
@endif
