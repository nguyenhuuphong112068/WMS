@extends ('layout.master')

@php
    /*
    |--------------------------------------------------------------------------
    | DỰ TRÙ - DỰ TRÙ VPP
    |--------------------------------------------------------------------------
    | Khai báo tại đây để dataTable / create / update / reject cùng đọc một nguồn.
    | Luồng trình ký 2 bước dùng chung khai báo config/estimate.php với dự trù hoá chất.
    */

    $estRoute = 'pages.estimate.vppEstimate.';
    $estLabel = 'phiếu mua hàng VPP';
    $estTitle = 'Mua Hàng VPP';
    $estIcon = 'fas fa-clipboard-check';
@endphp

@section('mainContent')
    @include('pages.estimate.VppEstimate.dataTable')
@endsection

@section('model')
    @include('pages.estimate.VppEstimate.create')
    {{-- Lập nhanh phiếu từ các VPP chọn ở tab "Tổng hợp đề nghị" --}}
    @if ($canCreateHere && $summary)
        @include('pages.estimate.VppEstimate.summaryEstimate')
    @endif
    @include('pages.estimate.VppEstimate.update')
    @include('pages.estimate.VppEstimate.reject')

    @include('pages.estimate.shared.submitModal')
    @include('pages.estimate.shared.historyModal')

@endsection
