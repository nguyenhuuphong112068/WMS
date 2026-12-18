@extends ('layout.master')

@php
    /*
    |--------------------------------------------------------------------------
    | THỐNG KÊ - THỐNG KÊ VPP
    |--------------------------------------------------------------------------
    | Trong kỳ đã chọn, mỗi bộ phận đã đề nghị liên phòng ban / sử dụng những VPP nào,
    | bao nhiêu - tab Đề nghị liên phòng ban (vpp_transfer_items) và tab Sử dụng
    | (vpp_exports type = export).
    */
    $stNum = fn($value) => rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.');
    $stDate = fn($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '—';
@endphp

@section('mainContent')
    @include('pages.statistic.Vpp.dataTable')
@endsection
