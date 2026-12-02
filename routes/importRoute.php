<?php

/*
|--------------------------------------------------------------------------
| NHÓM MENU: NHẬP
|--------------------------------------------------------------------------
| Controller : app/Http/Controllers/Pages/Import/...
| View       : resources/views/pages/import/...
| Tên route  : pages.import.<chứcNăng>.<action>
*/

use App\Http\Controllers\Pages\Import\ChemicalImportController;
use App\Http\Controllers\Pages\Import\MaterialImportController;
use App\Http\Controllers\Pages\Import\VppImportController;
use App\Http\Controllers\Pages\Import\StandardImportController;
use App\Http\Middleware\CheckLogin;
use Illuminate\Support\Facades\Route;

Route::prefix('/import')
    ->name('pages.import.')
    ->middleware(CheckLogin::class)
    ->group(function () {

        Route::prefix('/chemicalImport')->name('chemicalImport.')->controller(ChemicalImportController::class)->group(function () {
            Route::get('', 'index')->name('list');
            Route::post('store', 'store')->name('store');
            // Cảnh báo ngưỡng PL IV tức thời khi chọn hoá chất / gõ số lượng trong modal Nhập/Điều chỉnh
            Route::get('checkThreshold', 'checkThreshold')->name('checkThreshold');
            // Trang in nhãn dán lô hàng (mã vạch Code 128), mở tab mới rồi bấm In
            Route::get('label', 'label')->name('label');
            // Nhãn phụ: tên hoá chất, mã xuất nhập, định khu, mã QR
            Route::get('subLabel', 'subLabel')->name('subLabel');
            // Trang in nhãn báo về khi bấm In: ghi audit log in nhãn của lô nào, mấy cái, lúc nào
            Route::post('labelPrinted', 'labelPrinted')->name('labelPrinted');
            Route::get('history', 'history')->name('history');
            Route::post('update', 'update')->name('update');
            // Xác nhận kiểm tra lô đang "Chờ kiểm tra": bổ sung thông tin còn thiếu,
            // định khu lại vị trí thật, từ đó lô mới được cộng vào tồn kho
            Route::post('confirmCheck', 'confirmCheck')->name('confirmCheck');
            Route::get('download-attachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('delete-attachment', 'deleteAttachment')->name('deleteAttachment');
            // Đổi trạng thái Đang sử dụng / Ngưng sử dụng của một file đính kèm
            Route::post('toggle-attachment-status', 'toggleAttachmentStatus')->name('toggleAttachmentStatus');
            Route::post('upload-attachment', 'uploadAttachment')->name('uploadAttachment');
        });

        Route::prefix('/standardImport')->name('standardImport.')->controller(StandardImportController::class)->group(function () {
            Route::get('', 'index')->name('list');
            Route::post('store', 'store')->name('store');
            Route::get('history', 'history')->name('history');
            Route::post('update', 'update')->name('update');
            // Xác nhận kiểm tra lô đang "Chờ kiểm tra": bổ sung thông tin còn thiếu,
            // định khu lại vị trí thật, từ đó lô mới được cộng vào tồn kho
            Route::post('confirmCheck', 'confirmCheck')->name('confirmCheck');
            Route::get('download-attachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('delete-attachment', 'deleteAttachment')->name('deleteAttachment');
            // Đổi trạng thái Đang sử dụng / Ngưng sử dụng của một file đính kèm
            Route::post('toggle-attachment-status', 'toggleAttachmentStatus')->name('toggleAttachmentStatus');
            Route::post('upload-attachment', 'uploadAttachment')->name('uploadAttachment');
        });

        Route::prefix('/materialImport')->name('materialImport.')->controller(MaterialImportController::class)->group(function () {
            Route::get('', 'index')->name('list');
            // Modal chọn Đối Tượng (1 hoặc nhiều) để điền vào ô Mục đích sử dụng
            Route::get('purposeObjects', 'purposeObjects')->name('purposeObjects');
            Route::post('store', 'store')->name('store');
            // Trang in nhãn dán lô vật tư (mã QR), mở tab mới rồi bấm In
            Route::get('label', 'label')->name('label');
            // Trang in nhãn báo về khi bấm In: ghi audit log in nhãn của lô nào, mấy cái, lúc nào
            Route::post('labelPrinted', 'labelPrinted')->name('labelPrinted');
            Route::get('history', 'history')->name('history');
            Route::post('update', 'update')->name('update');
            // Xác nhận kiểm tra lô đang "Chờ kiểm tra": bổ sung thông tin còn thiếu,
            // định khu lại vị trí thật, từ đó lô mới được cộng vào tồn kho
            Route::post('confirmCheck', 'confirmCheck')->name('confirmCheck');
            Route::get('download-attachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('delete-attachment', 'deleteAttachment')->name('deleteAttachment');
            // Đổi trạng thái Đang sử dụng / Ngưng sử dụng của một file đính kèm
            Route::post('toggle-attachment-status', 'toggleAttachmentStatus')->name('toggleAttachmentStatus');
            Route::post('upload-attachment', 'uploadAttachment')->name('uploadAttachment');
        });

        // VPP - nhân bản từ nhóm /materialImport (module VPP tách khỏi Vật Tư, bộ bảng vpp_*)
        Route::prefix('/vppImport')->name('vppImport.')->controller(VppImportController::class)->group(function () {
            Route::get('', 'index')->name('list');
            // Modal chọn Đối Tượng (1 hoặc nhiều) để điền vào ô Mục đích sử dụng
            Route::get('purposeObjects', 'purposeObjects')->name('purposeObjects');
            Route::post('store', 'store')->name('store');
            // Trang in nhãn dán lô VPP (mã QR), mở tab mới rồi bấm In
            Route::get('label', 'label')->name('label');
            // Trang in nhãn báo về khi bấm In: ghi audit log in nhãn của lô nào, mấy cái, lúc nào
            Route::post('labelPrinted', 'labelPrinted')->name('labelPrinted');
            Route::get('history', 'history')->name('history');
            Route::post('update', 'update')->name('update');
            // Xác nhận kiểm tra lô đang "Chờ kiểm tra": bổ sung thông tin còn thiếu,
            // định khu lại vị trí thật, từ đó lô mới được cộng vào tồn kho
            Route::post('confirmCheck', 'confirmCheck')->name('confirmCheck');
            Route::get('download-attachment/{id}', 'downloadAttachment')->name('downloadAttachment');
            Route::post('delete-attachment', 'deleteAttachment')->name('deleteAttachment');
            // Đổi trạng thái Đang sử dụng / Ngưng sử dụng của một file đính kèm
            Route::post('toggle-attachment-status', 'toggleAttachmentStatus')->name('toggleAttachmentStatus');
            Route::post('upload-attachment', 'uploadAttachment')->name('uploadAttachment');
        });
    });
