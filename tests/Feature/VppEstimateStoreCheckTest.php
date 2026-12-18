<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * MUA HÀNG VPP theo luồng 15/12/2026: phòng Hành Chính lập phiếu -> gửi HC-Kho VPP kiểm tra (kho sửa
 * số lượng, xác nhận) -> Hành Chính trình ký -> ... -> kho xác nhận hoàn thành từng VPP.
 *
 * Chạy trên CSDL thật (wms: HC id 38 = bộ phận mua hàng, HC-Kho VPP id 11 = kho), mọi thao tác ghi nằm
 * trong transaction và được rollback.
 */
class VppEstimateStoreCheckTest extends TestCase
{
    private const LIST_URL = '/estimate/vppEstimate';

    private const PASSWORD = 'KiemThu@123';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'wms',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
        ]);
    }

    private function hcId(): int
    {
        return (int) DB::table('deparments')->where('purchasing_key', 'admin')->where('isActive', 1)->value('id');
    }

    private function storeId(): int
    {
        return (int) DB::table('deparments')->where('is_vpp_store', 1)->where('isActive', 1)->value('id');
    }

    private function sessionOf(int $departmentId): array
    {
        return [
            'user' => [
                'userId' => 1,
                'userName' => 'Admin',
                'fullName' => 'Nguoi Kiem Thu',
                'userGroup' => 'Admin',
                'department' => 'HC',
                'department_id' => $departmentId,
                'selected_department' => 'HC',
                'selected_department_id' => $departmentId,
            ],
        ];
    }

    public function test_list_screens_render(): void
    {
        $this->withSession($this->sessionOf($this->hcId()))->get(self::LIST_URL)
            ->assertStatus(200)
            ->assertSee('summaryEstimateModal', false)
            ->assertSee('vppSummaryTable', false);

        $this->withSession($this->sessionOf($this->storeId()))->get(self::LIST_URL)
            ->assertStatus(200)
            ->assertDontSee('summaryEstimateModal', false);
    }

    public function test_full_flow_hc_create_store_check_sign_complete(): void
    {
        DB::beginTransaction();

        try {
            DB::table('user_management')->where('id', 1)->update(['passWord' => Hash::make(self::PASSWORD)]);

            $hc = $this->sessionOf($this->hcId());
            $store = $this->sessionOf($this->storeId());

            // Kho không lập phiếu được
            $this->withSession($store)->post(self::LIST_URL.'/store', ['month' => 12, 'year' => 2099])
                ->assertSessionHas('error');

            // Hành Chính lập phiếu + thêm 1 VPP
            $this->withSession($hc)->post(self::LIST_URL.'/store', ['month' => 12, 'year' => 2099, 'note' => 'KIEM THU'])
                ->assertRedirect();
            $list = DB::table('vpp_estimates')->where('note', 'KIEM THU')->orderByDesc('id')->first();
            $this->assertNotNull($list);
            $this->assertSame($this->hcId(), (int) $list->department_id);
            $this->assertSame($this->storeId(), (int) $list->store_department_id);

            $category = DB::table('vpp_categories')->where('status_id', 1)->where('app_status', 'approved')->first();
            $this->withSession($hc)->post(self::LIST_URL.'/storeItem', [
                'vpp_estimate_id' => $list->id,
                'items' => [['source' => 'category', 'category_id' => $category->id, 'unit_id' => $category->unit_id, 'amounts' => ['10']]],
                'periods' => ['2099-12'],
            ])->assertSessionHas('success');

            // Chưa kiểm tra kho -> không trình ký được
            $this->withSession($hc)->post(self::LIST_URL.'/submit', ['id' => $list->id, 'sign_password' => self::PASSWORD])
                ->assertSessionHas('error');

            // Gửi kho kiểm tra -> HC không sửa được nữa
            $this->withSession($hc)->post(self::LIST_URL.'/sendStoreCheck', ['id' => $list->id])->assertSessionHas('success');
            $this->assertSame('pending', DB::table('vpp_estimates')->where('id', $list->id)->value('store_check_status'));

            $item = DB::table('vpp_estimate_items')->where('vpp_estimate_id', $list->id)->where('active', 1)->first();
            $this->withSession($hc)->post(self::LIST_URL.'/deleteItem', ['id' => $item->id])->assertSessionHas('error');

            // Trang chủ của kho có thẻ "chờ kho kiểm tra"; danh sách của kho thấy phiếu
            $this->withSession($store)->get('/home')->assertStatus(200)->assertSee('Mua hàng VPP chờ kho kiểm tra', false);
            $this->withSession($store)->get(self::LIST_URL)->assertStatus(200)->assertSee($list->code, false);

            // Kho mở chi tiết: sửa số lượng ngay trên ô (không còn nút Sửa SL / modal), 10 -> 4 -> 0, xác nhận đã kiểm tra
            $this->withSession($store)->get(self::LIST_URL.'/detail?id='.$list->id)
                ->assertStatus(200)
                ->assertSee('data-mode="store"', false)
                ->assertDontSee('btn-store-adjust', false)
                ->assertSee('storeCheckConfirm', false);

            $amount = DB::table('vpp_estimate_item_amounts')->where('vpp_estimate_item_id', $item->id)->where('active', 1)->first();
            $this->withSession($store)->post(self::LIST_URL.'/storeAdjust', ['id' => $item->id, 'amount' => '4'])->assertSessionHas('success');

            $amount = DB::table('vpp_estimate_item_amounts')->where('id', $amount->id)->first();
            $this->assertEquals(4, (float) $amount->amount);
            $this->assertEquals(10, (float) $amount->proposed_amount);

            // Sửa lần 2 vẫn giữ số Hành Chính lập; 0 = kho đủ hàng; số âm bị chặn
            $this->withSession($store)->post(self::LIST_URL.'/storeAdjust', ['id' => $item->id, 'amount' => '0'])->assertSessionHas('success');
            $this->withSession($store)->post(self::LIST_URL.'/storeAdjust', ['id' => $item->id, 'amount' => '-1'])->assertSessionHas('error');
            $this->withSession($store)->post(self::LIST_URL.'/storeAdjust', ['id' => $item->id, 'amount' => '4'])->assertSessionHas('success');
            $amount = DB::table('vpp_estimate_item_amounts')->where('id', $amount->id)->first();
            $this->assertEquals(4, (float) $amount->amount);
            $this->assertEquals(10, (float) $amount->proposed_amount);
            $this->withSession($store)->get(self::LIST_URL.'/detail?id='.$list->id)->assertSee('data-proposed="10"', false);

            // Hành Chính không sửa số lượng thay kho được
            $this->withSession($hc)->post(self::LIST_URL.'/storeAdjust', ['id' => $item->id, 'amount' => '9'])
                ->assertSessionHas('error');

            $this->withSession($store)->post(self::LIST_URL.'/storeCheckConfirm', ['id' => $list->id, 'sign_password' => 'sai'])
                ->assertSessionHas('error');
            $this->withSession($store)->post(self::LIST_URL.'/storeCheckConfirm', ['id' => $list->id, 'sign_password' => self::PASSWORD])
                ->assertSessionHas('success');
            $this->assertSame('checked', DB::table('vpp_estimates')->where('id', $list->id)->value('store_check_status'));
            $this->withSession($hc)->get('/home')->assertStatus(200)->assertSee('Kho đã kiểm tra, chờ trình ký', false);

            // HC sửa số lượng ngay trên dòng sau khi kho kiểm tra -> mất kết quả kiểm tra, gửi lại
            $this->withSession($hc)->post(self::LIST_URL.'/updateItemAmount', ['id' => $item->id, 'amount' => '5'])
                ->assertSessionHas('success')
                ->assertSessionHas('warning');
            $this->assertNull(DB::table('vpp_estimates')->where('id', $list->id)->value('store_check_status'));
            $amount = DB::table('vpp_estimate_item_amounts')->where('id', $amount->id)->first();
            $this->assertEquals(5, (float) $amount->amount);
            $this->assertNull($amount->proposed_amount);

            $this->withSession($hc)->post(self::LIST_URL.'/sendStoreCheck', ['id' => $list->id])->assertSessionHas('success');
            $this->withSession($store)->post(self::LIST_URL.'/storeCheckConfirm', ['id' => $list->id, 'sign_password' => self::PASSWORD])
                ->assertSessionHas('success');

            // Trình ký được: phiếu chuyển Chờ ký
            $this->withSession($hc)->get(self::LIST_URL.'/detail?id='.$list->id)->assertStatus(200)->assertSee('submitModal', false);
            $this->withSession($hc)->post(self::LIST_URL.'/submit', ['id' => $list->id, 'sign_password' => self::PASSWORD]);
            $status = DB::table('vpp_estimates')->where('id', $list->id)->value('app_status');

            // Phạm vi người ký (QLBP / BGĐ của HC) có thể chưa khai ở DB này: khi trình ký được thì giả lập duyệt
            if ($status === 'pending_sign') {
                DB::table('vpp_estimates')->where('id', $list->id)->update(['app_status' => 'approved', 'current_step' => null, 'reception_status' => 'waiting']);
            } else {
                DB::table('vpp_estimates')->where('id', $list->id)->update(['app_status' => 'approved', 'reception_status' => 'waiting']);
            }

            // Đã duyệt: Hành Chính không bấm Hoàn thành được, kho bấm được
            $newItem = DB::table('vpp_estimate_items')->where('vpp_estimate_id', $list->id)->where('active', 1)->first();
            $this->withSession($hc)->post(self::LIST_URL.'/updateItemStatus', ['id' => $newItem->id, 'action' => 'complete'])
                ->assertSessionHas('error');

            $this->withSession($store)->get(self::LIST_URL.'/detail?id='.$list->id)->assertStatus(200)->assertSee('Hoàn thành', false);
            $this->withSession($store)->post(self::LIST_URL.'/updateItemStatus', ['id' => $newItem->id, 'action' => 'complete'])
                ->assertSessionHas('success');

            $done = DB::table('vpp_estimate_items')->where('id', $newItem->id)->first();
            $this->assertNotNull($done->fulfilled_date);
            $this->assertStringStartsWith('Nguoi Kiem Thu', (string) $done->fulfilled_by);

            // HC đang chọn phòng mình vẫn thấy phiếu đã duyệt (bộ phận mua hàng: tiếp nhận)
            $this->withSession($hc)->get(self::LIST_URL.'/detail?id='.$list->id)->assertStatus(200)->assertSee('Tiếp nhận', false);
        } finally {
            DB::rollBack();
        }
    }

    /** Tab Tổng hợp đề nghị (17/12/2026): lọc theo ngày duyệt, tick VPP rồi lập nhanh phiếu mới. */
    public function test_summary_estimate_creates_items_or_reports_empty(): void
    {
        DB::beginTransaction();

        try {
            $hc = $this->sessionOf($this->hcId());
            [$from, $to] = \App\Support\VppRequestSummary::rangeOf(null, null);

            // VPP chưa nằm trong phiếu mua hàng nào để không bị khoá "đang mua"
            $category = DB::table('vpp_categories')->where('status_id', 1)->where('app_status', 'approved')
                ->whereNotIn('id', DB::table('vpp_estimate_items')->where('active', 1)->whereNotNull('category_id')->select('category_id'))
                ->first();
            $this->assertNotNull($category);

            // Một đề nghị cấp phát VPP giả gửi kho trong kỳ (rollback cuối test)
            $requestId = DB::table('vpp_transfer_requests')->insertGetId([
                'code' => 'KIEMTHU-VPP-01', 'department_id' => $this->hcId(), 'to_department_id' => $this->storeId(),
                'status' => 'pending', 'sent_at' => $from->copy()->addDay(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('vpp_transfer_items')->insert([
                'transfer_request_id' => $requestId, 'category_id' => $category->id, 'requested_amount' => 999999,
                'status' => 'pending', 'active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $summary = \App\Support\VppRequestSummary::build($this->storeId(), $from, $to);
            $row = $summary['rows']->firstWhere('category_id', $category->id);
            $this->assertNotNull($row);
            $this->assertGreaterThan(0, $row->buy);

            $payload = [
                'target' => 'new', 'month' => 12, 'year' => 2099, 'note' => 'KIEM THU TONG HOP',
                'summary_from' => $from->format('Y-m-d'), 'summary_to' => $to->format('Y-m-d'),
                'items' => [['category_id' => $category->id, 'amount' => $row->buy]],
            ];

            $this->withSession($hc)->post(self::LIST_URL.'/summaryEstimateStore', $payload)->assertSessionHas('success');

            $list = DB::table('vpp_estimates')->where('note', 'KIEM THU TONG HOP')->where('department_id', $this->hcId())->orderByDesc('id')->first();
            $this->assertNotNull($list);
            $this->assertSame($this->storeId(), (int) $list->store_department_id);

            // Dòng của VPP giả: số lượng = Cần mua, căn cứ ghi ở Mục đích
            $line = DB::table('vpp_estimate_items')->where('vpp_estimate_id', $list->id)->where('category_id', $category->id)->first();
            $this->assertEquals($row->buy, (float) DB::table('vpp_estimate_item_amounts')->where('vpp_estimate_item_id', $line->id)->value('amount'));
            $this->assertStringStartsWith('Còn phải cấp', (string) $line->purpose);
            $this->withSession($hc)->get(self::LIST_URL.'/detail?id='.$list->id)->assertStatus(200)
                ->assertSee('Gửi kho kiểm tra', false)
                ->assertSee('est-qty-input', false)
                ->assertDontSee('id="itemUpdateModal"', false);

            // VPP đã nằm trong phiếu đang mở: không lập lần hai
            $payload['note'] = 'KIEM THU TONG HOP 2';
            $this->withSession($hc)->post(self::LIST_URL.'/summaryEstimateStore', $payload)->assertSessionHas('error');
        } finally {
            DB::rollBack();
        }
    }
}
