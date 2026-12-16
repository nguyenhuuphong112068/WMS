<?php

/*
|--------------------------------------------------------------------------
| NHÓM MENU: DỰ TRÙ
|--------------------------------------------------------------------------
| Controller : app/Http/Controllers/Pages/Estimate/...
| View       : resources/views/pages/estimate/...
| Tên route  : pages.estimate.<chứcNăng>.<action>
|
| chemicalEstimate / standardEstimate / materialEstimate: phòng ban lập phiếu dự trù,
| khai mặt hàng + số lượng theo tháng, rồi trình ký theo quy trình động do người lập tự
| khai (tối thiểu 2 bước, bước cuối là Ban Giám Đốc). Duyệt xong phiếu tự đánh dấu đã
| tiếp nhận - không còn màn "Tiếp Nhận Dự Trù".
*/

use App\Http\Controllers\Pages\Estimate\ChemicalEstimateController;
use App\Http\Controllers\Pages\Estimate\MaterialEstimateController;
use App\Http\Controllers\Pages\Estimate\VppEstimateController;
use App\Http\Controllers\Pages\Estimate\StandardEstimateController;
use App\Http\Middleware\CheckLogin;
use Illuminate\Support\Facades\Route;

Route::prefix('/estimate')
    ->name('pages.estimate.')
    ->middleware(CheckLogin::class)
    ->group(function () {

        Route::prefix('/chemicalEstimate')->name('chemicalEstimate.')->controller(ChemicalEstimateController::class)->group(function () {
            Route::get('', 'index')->name('list');
            Route::get('detail', 'detail')->name('detail');
            Route::get('history', 'history')->name('history');
            // Tab "Đơn dự trù đã được phê duyệt": xuất Excel 1 phiếu hoặc nhiều phiếu (ids[]) vào cùng 1 file
            Route::get('exportApproved', 'exportApproved')->name('exportApproved');

            // Tab "Danh sách hoá chất cần dự trù" (tồn dưới ngưỡng tối thiểu): chọn nhiều mã rồi lập phiếu
            Route::post('watchlistEstimateStore', 'watchlistEstimateStore')->name('watchlistEstimateStore');

            // Đầu phiếu
            Route::post('store', 'store')->name('store');
            Route::post('update', 'update')->name('update');
            Route::post('destroy', 'destroy')->name('destroy');

            // Mặt hàng dự trù + số lượng theo tháng
            Route::post('storeItem', 'storeItem')->name('storeItem');
            Route::post('updateItem', 'updateItem')->name('updateItem');
            Route::post('deleteItem', 'deleteItem')->name('deleteItem');

            // File đính kèm theo từng mục dự trù (xoá mềm)
            Route::post('uploadAttachment', 'uploadAttachment')->name('uploadAttachment');
            Route::get('downloadAttachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('deleteAttachment', 'deleteAttachment')->name('deleteAttachment');

            // Cảnh báo ngưỡng PL IV tức thời khi chọn hoá chất / nhập số lượng trong modal
            Route::get('checkThreshold', 'checkThreshold')->name('checkThreshold');
            // Nút "Chi tiết" của cảnh báo: các lượng đóng góp (tồn theo lô, dự trù chưa hoàn thành, lần này)
            Route::get('thresholdDetail', 'thresholdDetail')->name('thresholdDetail');

            // Trình ký cố định 2 bước: Quản Lý Bộ Phận của phòng -> Ban Giám Đốc người lập chọn.
            // signStep ký bước đang chờ của phiếu thuộc phòng đang chọn.
            Route::post('submit', 'submit')->name('submit');
            Route::post('signStep', 'signStep')->name('signStep');
            Route::post('reject', 'reject')->name('reject');

            // Cập nhật ngày mong muốn giao khi đã duyệt
            Route::post('updateItemStatus', 'updateItemStatus')->name('updateItemStatus');
            // Huỷ mục cần xác nhận của cả phòng đề nghị và bộ phận mua hàng
            Route::post('purchaseCancel', 'purchaseCancel')->name('purchaseCancel');
            // Bộ phận mua hàng tiếp nhận phiếu vừa được Ban Giám Đốc duyệt (lưu người + ngày tiếp nhận)
            Route::post('receive', 'receive')->name('receive');
            Route::post('updatePromisedDate', 'updatePromisedDate')->name('updatePromisedDate');
            Route::get('getPromisedDateHistory/{itemId}', 'getPromisedDateHistory')->name('getPromisedDateHistory');
            Route::post('storeItemChat', 'storeItemChat')->name('storeItemChat');
        });

        // Dự trù chất chuẩn: cùng luồng trình ký 2 bước với dự trù hoá chất,
        // dữ liệu nằm ở bộ bảng standard_estimates riêng.
        Route::prefix('/standardEstimate')->name('standardEstimate.')->controller(StandardEstimateController::class)->group(function () {
            Route::get('', 'index')->name('list');
            Route::get('detail', 'detail')->name('detail');
            Route::get('history', 'history')->name('history');
            // Tab "Đơn dự trù đã được phê duyệt": xuất Excel 1 phiếu hoặc nhiều phiếu (ids[]) vào cùng 1 file
            Route::get('exportApproved', 'exportApproved')->name('exportApproved');

            // Tab "Danh sách chất chuẩn cần dự trù" (tồn dưới ngưỡng tối thiểu): chọn nhiều mã rồi lập phiếu
            Route::post('watchlistEstimateStore', 'watchlistEstimateStore')->name('watchlistEstimateStore');

            // Đầu phiếu
            Route::post('store', 'store')->name('store');
            Route::post('update', 'update')->name('update');
            Route::post('destroy', 'destroy')->name('destroy');

            // Chất chuẩn dự trù + số lượng theo tháng
            Route::post('storeItem', 'storeItem')->name('storeItem');
            Route::post('updateItem', 'updateItem')->name('updateItem');
            Route::post('deleteItem', 'deleteItem')->name('deleteItem');

            // File đính kèm theo từng mục dự trù (xoá mềm)
            Route::post('uploadAttachment', 'uploadAttachment')->name('uploadAttachment');
            Route::get('downloadAttachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('deleteAttachment', 'deleteAttachment')->name('deleteAttachment');

            // Trình ký cố định 2 bước: Quản Lý Bộ Phận của phòng -> Ban Giám Đốc người lập chọn.
            // signStep ký bước đang chờ của phiếu thuộc phòng đang chọn.
            Route::post('submit', 'submit')->name('submit');
            Route::post('signStep', 'signStep')->name('signStep');
            Route::post('reject', 'reject')->name('reject');

            // Cập nhật ngày mong muốn giao khi đã duyệt
            Route::post('updateItemStatus', 'updateItemStatus')->name('updateItemStatus');
            // Huỷ mục cần xác nhận của cả phòng đề nghị và bộ phận mua hàng
            Route::post('purchaseCancel', 'purchaseCancel')->name('purchaseCancel');
            // Bộ phận mua hàng tiếp nhận phiếu vừa được Ban Giám Đốc duyệt (lưu người + ngày tiếp nhận)
            Route::post('receive', 'receive')->name('receive');
            Route::post('updatePromisedDate', 'updatePromisedDate')->name('updatePromisedDate');
            Route::get('getPromisedDateHistory/{itemId}', 'getPromisedDateHistory')->name('getPromisedDateHistory');
            Route::post('storeItemChat', 'storeItemChat')->name('storeItemChat');
        });

        // Dự trù vật tư: cùng luồng trình ký 2 bước, dữ liệu ở bộ bảng material_estimates.
        Route::prefix('/materialEstimate')->name('materialEstimate.')->controller(MaterialEstimateController::class)->group(function () {
            Route::get('', 'index')->name('list');
            Route::get('detail', 'detail')->name('detail');
            Route::get('history', 'history')->name('history');
            // Tab "Đơn dự trù đã được phê duyệt": xuất Excel 1 phiếu hoặc nhiều phiếu (ids[]) vào cùng 1 file
            Route::get('exportApproved', 'exportApproved')->name('exportApproved');

            // Tab "Danh sách vật tư cần dự trù" (vật tư Cung Ứng mua): chọn nhiều vật tư rồi lập
            // phiếu dự trù. Vật tư Hành Chính mua đề nghị kho VPP ở Sử Dụng Vật Tư (tab Đề nghị VPP).
            Route::post('watchlistDismiss', 'watchlistDismiss')->name('watchlistDismiss');
            Route::post('watchlistEstimateStore', 'watchlistEstimateStore')->name('watchlistEstimateStore');

            // Đầu phiếu
            Route::post('store', 'store')->name('store');
            Route::post('update', 'update')->name('update');
            Route::post('destroy', 'destroy')->name('destroy');

            // Vật tư dự trù + số lượng theo tháng
            Route::post('storeItem', 'storeItem')->name('storeItem');
            Route::post('updateItem', 'updateItem')->name('updateItem');
            Route::post('deleteItem', 'deleteItem')->name('deleteItem');

            // File đính kèm của phiếu (xoá mềm)
            Route::post('uploadAttachment', 'uploadAttachment')->name('uploadAttachment');
            Route::get('downloadAttachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('deleteAttachment', 'deleteAttachment')->name('deleteAttachment');

            // Huỷ mục dự trù cần xác nhận của cả phòng đề nghị và bộ phận mua hàng
            Route::post('purchaseCancel', 'purchaseCancel')->name('purchaseCancel');
            // Bộ phận mua hàng tiếp nhận phiếu vừa được Ban Giám Đốc duyệt (lưu người + ngày tiếp nhận)
            Route::post('receive', 'receive')->name('receive');

            // Trình ký cố định 2 bước: Quản Lý Bộ Phận của phòng -> Ban Giám Đốc người lập chọn.
            // signStep ký bước đang chờ của phiếu thuộc phòng đang chọn.
            Route::post('submit', 'submit')->name('submit');
            Route::post('signStep', 'signStep')->name('signStep');
            Route::post('reject', 'reject')->name('reject');

            // Cập nhật ngày mong muốn giao khi đã duyệt
            Route::post('updateItemStatus', 'updateItemStatus')->name('updateItemStatus');
            Route::post('updatePromisedDate', 'updatePromisedDate')->name('updatePromisedDate');
            Route::get('getPromisedDateHistory/{itemId}', 'getPromisedDateHistory')->name('getPromisedDateHistory');
            Route::post('storeItemChat', 'storeItemChat')->name('storeItemChat');
        });

        // VPP - nhân bản từ nhóm /materialEstimate (module VPP tách khỏi Vật Tư, bộ bảng vpp_*)
        Route::prefix('/vppEstimate')->name('vppEstimate.')->controller(VppEstimateController::class)->group(function () {
            Route::get('', 'index')->name('list');
            Route::get('detail', 'detail')->name('detail');
            Route::get('history', 'history')->name('history');
            // Tab "Đơn dự trù đã được phê duyệt": xuất Excel 1 phiếu hoặc nhiều phiếu (ids[]) vào cùng 1 file
            Route::get('exportApproved', 'exportApproved')->name('exportApproved');

            // Tab "Danh sách VPP cần dự trù" (VPP Cung Ứng mua): chọn nhiều VPP rồi lập
            // phiếu dự trù. VPP Hành Chính mua đề nghị kho VPP ở Sử Dụng VPP (tab Đề nghị VPP).
            Route::post('watchlistDismiss', 'watchlistDismiss')->name('watchlistDismiss');
            Route::post('watchlistEstimateStore', 'watchlistEstimateStore')->name('watchlistEstimateStore');

            // Đầu phiếu
            Route::post('store', 'store')->name('store');
            Route::post('update', 'update')->name('update');
            Route::post('destroy', 'destroy')->name('destroy');

            // Phòng Hành Chính lập phiếu từ Tổng hợp đề nghị cấp phát VPP của tháng, gửi HC-Kho VPP kiểm tra;
            // kho sửa số lượng theo tồn rồi xác nhận Đã kiểm tra - Hành Chính mới trình ký được
            Route::post('summaryEstimateStore', 'summaryEstimateStore')->name('summaryEstimateStore');
            Route::post('sendStoreCheck', 'sendStoreCheck')->name('sendStoreCheck');
            Route::post('storeAdjust', 'storeAdjust')->name('storeAdjust');
            Route::post('storeCheckConfirm', 'storeCheckConfirm')->name('storeCheckConfirm');

            // VPP dự trù + số lượng theo tháng
            Route::post('storeItem', 'storeItem')->name('storeItem');
            Route::post('updateItem', 'updateItem')->name('updateItem');
            Route::post('deleteItem', 'deleteItem')->name('deleteItem');

            // File đính kèm của phiếu (xoá mềm)
            Route::post('uploadAttachment', 'uploadAttachment')->name('uploadAttachment');
            Route::get('downloadAttachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('deleteAttachment', 'deleteAttachment')->name('deleteAttachment');

            // Huỷ mục dự trù cần xác nhận của cả phòng đề nghị và bộ phận mua hàng
            Route::post('purchaseCancel', 'purchaseCancel')->name('purchaseCancel');
            // Bộ phận mua hàng tiếp nhận phiếu vừa được Ban Giám Đốc duyệt (lưu người + ngày tiếp nhận)
            Route::post('receive', 'receive')->name('receive');

            // Trình ký cố định 2 bước: Quản Lý Bộ Phận của phòng -> Ban Giám Đốc người lập chọn.
            // signStep ký bước đang chờ của phiếu thuộc phòng đang chọn.
            Route::post('submit', 'submit')->name('submit');
            Route::post('signStep', 'signStep')->name('signStep');
            Route::post('reject', 'reject')->name('reject');

            // Hoàn thành / Huỷ mục đã duyệt (mua hàng VPP không có ngày mong muốn / ngày hẹn đáp ứng)
            Route::post('updateItemStatus', 'updateItemStatus')->name('updateItemStatus');
        });
    });
