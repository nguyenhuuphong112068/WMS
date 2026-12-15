<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lịch sử phân quyền ở trang Danh Sách Nhóm Quyền (RoleController):
 * tick / bỏ tick quyền cho nhóm quyền, thêm / sửa / xoá nhóm quyền.
 * Lưu kèm tên nhóm quyền + tên quyền tại thời điểm thao tác để vẫn đọc được khi đã xoá / đổi tên.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('role_permission_histories')) {
            return;
        }

        Schema::create('role_permission_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id')->index();
            $table->string('role_name')->nullable();
            // grant | revoke | role_create | role_update | role_delete
            $table->string('action', 30);
            $table->unsignedBigInteger('permission_id')->nullable()->index();
            $table->string('permission_name')->nullable();
            $table->text('note')->nullable();
            $table->string('created_by')->nullable();
            $table->string('created_by_user')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission_histories');
    }
};
