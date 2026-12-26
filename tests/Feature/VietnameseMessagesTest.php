<?php

namespace Tests\Feature;

use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Mọi câu báo lỗi mặc định phải là tiếng Việt (URS 3.4.24). Không đụng CSDL.
 */
class VietnameseMessagesTest extends TestCase
{
    public function test_du_cau_bao_loi_nhu_ban_goc_cua_laravel(): void
    {
        $en = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $vi = require lang_path('vi/validation.php');
        unset($en['custom'], $en['attributes']);

        foreach (Arr::dot($en) as $key => $text) {
            $this->assertTrue(Arr::has($vi, $key), "Thiếu câu tiếng Việt: $key");
            $this->assertNotSame($text, Arr::get($vi, $key));
            $this->assertMatchesRegularExpression('/[^\x00-\x7F]/', Arr::get($vi, $key));
        }
    }

    public function test_tep_qua_dung_luong_bao_theo_mb(): void
    {
        $rules = ['id' => 'required|integer', 'attachments' => 'required|array', 'attachments.*' => 'file|max:20480'];

        $v = Validator::make(['id' => 1, 'attachments' => [UploadedFile::fake()->create('a.pdf', 20481)]], $rules);
        $this->assertSame('Tệp đính kèm vượt quá dung lượng tối đa 20 MB mỗi tệp.', $v->errors()->first());

        $this->assertTrue(Validator::make(['id' => 1, 'attachments' => [UploadedFile::fake()->create('a.pdf', 20480)]], $rules)->passes());
    }

    public function test_ten_truong_va_cau_rieng(): void
    {
        $v = Validator::make(['content' => str_repeat('a', 1001), 'items' => [['issued_amount' => 'x']]],
            ['content' => 'max:1000', 'items.*.issued_amount' => 'numeric']);
        $this->assertSame(['Nội dung không được dài quá 1000 ký tự.', 'Số lượng cấp phải là số.'], $v->errors()->all());

        // Câu riêng của màn hình vẫn được ưu tiên, :max vẫn được thay
        $v = Validator::make(['note' => 'abc'], ['note' => 'max:2'], ['note.max' => 'Ghi chú tối đa :max ký tự.']);
        $this->assertSame('Ghi chú tối đa 2 ký tự.', $v->errors()->first());
    }

    public function test_loi_http_tieng_viet(): void
    {
        config(['app.debug' => false]);
        Route::get('/_t/413', fn () => throw new PostTooLargeException('The POST data is too large.'));
        Route::get('/_t/419', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
        Route::get('/_t/403', fn () => abort(403, 'Phòng này chỉ xem'));
        Route::get('/_t/403b', fn () => abort(403));
        Route::get('/_t/500', fn () => throw new \RuntimeException('Boom'));
        Route::get('/_t/422', fn () => request()->validate(['id' => 'required', 'content' => 'required', 'note' => 'required']));

        $expect = [
            '413' => 'Dữ liệu hoặc tệp tải lên quá lớn',
            '419' => 'Trang đã hết hạn, vui lòng tải lại trang rồi thực hiện lại',
            '403' => 'Phòng này chỉ xem',
            '403b' => 'Bạn không có quyền thực hiện thao tác này',
            '404' => 'Không tìm thấy trang hoặc dữ liệu',
            '500' => 'Hệ thống gặp lỗi, vui lòng thử lại hoặc báo quản trị viên',
        ];

        foreach ($expect as $path => $message) {
            $this->getJson("/_t/$path")->assertStatus((int) $path)->assertJsonPath('message', $message);
            $this->get("/_t/$path")->assertStatus((int) $path)->assertSee($message);
        }

        $this->post('/_t/404')->assertSee('Không tìm thấy');
        $this->post('/_t/403')->assertStatus(405)->assertSee('Thao tác không hợp lệ');
        $this->getJson('/_t/422')->assertJsonPath('message', 'Bản ghi không được để trống. (và 2 lỗi khác)');
    }
}
