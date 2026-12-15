<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 12/12/2026 Nhãn "Loại bỏ - Chờ huỷ" chỉ in ở tab "Cách ly - Loại bỏ - Huỷ › Đã loại bỏ - chờ huỷ" của
 * Sử Dụng Hoá Chất / Vật Tư / Chất Chuẩn (XxxQuarantineController::label), cùng quyền với nút Ghi nhận
 * huỷ (export_*_quarantine). Sổ Cấp Phát Vật Tư (export_material_label) không in nhãn này nữa.
 * Chỉ sửa diễn giải quyền - không đổi gán quyền.
 */
return new class extends Migration
{
    private const LABEL_NOTE = 'In nhãn Loại bỏ - Chờ huỷ (QR %s) cho phiếu ở tab Đã loại bỏ - chờ huỷ. Mỗi lần in được ghi Audit Trail.';

    private function descriptions(): array
    {
        return [
            'export_material_quarantine' => 'Bước 1 và 3 của quy trình vật tư hỏng ở tab Cách ly - Loại bỏ - Huỷ: lập phiếu Cách ly (chọn mã xuất nhập, số lượng, định khu Chờ Quyết Định, lý do; hàng bị trừ tồn ngay) và ghi nhận Huỷ khi đã tiêu huỷ thực tế (ghi phương pháp, nhập lại mật khẩu).'
                ."\n".sprintf(self::LABEL_NOTE, 'mã xuất nhập'),
            'export_chemical_quarantine' => 'Bước 1 và 3 của quy trình hoá chất hỏng: bấm Cách ly trên lô ở Tồn Kho Hoá Chất (số lượng, định khu Chờ Quyết Định, lý do; hàng bị trừ tồn ngay) và ghi nhận Huỷ ở tab Cách ly - Loại bỏ - Huỷ khi đã tiêu huỷ thực tế (nhập lại mật khẩu).'
                ."\n".sprintf(self::LABEL_NOTE, 'mã xuất nhập'),
            'export_standard_quarantine' => 'Bước 1 và 3 của quy trình ống chuẩn hỏng: bấm Cách ly trên ống ở Tồn Kho Chất Chuẩn (số lượng, định khu Chờ Quyết Định, lý do; trừ tồn ngay), sửa phiếu đang chờ quyết định, và ghi nhận Huỷ khi đã tiêu huỷ thực tế (nhập lại mật khẩu).'
                ."\n".sprintf(self::LABEL_NOTE, 'mã ống chuẩn'),
            'export_material_label' => 'In nhãn cấp phát (tên vật tư, ngày cấp, hạn dùng, số lượng, người đề nghị, mục đích, QR mã xuất nhập) cho một dòng ở tab Sổ cấp phát. Mỗi lần in được ghi Audit Trail.'
                ."\nCũng in được nhãn Cách ly - Chờ quyết định cho dòng sinh từ phiếu cách ly đang chờ quyết định."
                ."\nLưu ý: nhãn Loại bỏ - Chờ huỷ in ở tab Cách ly - Loại bỏ - Huỷ › Đã loại bỏ - chờ huỷ (quyền Cách Ly / Huỷ Vật Tư Hỏng). Phiếu cách ly đã huỷ / trả về kho, dòng loại bỏ lập thẳng và cấp phát liên phòng ban không có nhãn.",
        ];
    }

    public function up(): void
    {
        foreach ($this->descriptions() as $name => $description) {
            DB::table('permissions')->where('name', $name)->update(['description' => $description, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Chỉ là diễn giải quyền, không cần khôi phục bản cũ.
    }
};
