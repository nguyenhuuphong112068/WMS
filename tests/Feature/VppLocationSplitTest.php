<?php

namespace Tests\Feature;

use App\Support\DepartmentVpp;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 16/12/2026 VPP NHIỀU ĐỊNH KHU:
 *  - Danh Mục > VPP Của Phòng khai được một hoặc nhiều định khu (vpp_department_category_location,
 *    default_location_id = định khu đầu tiên).
 *  - Xác nhận kiểm tra Đạt một lô VPP cất ở nhiều vị trí = TÁCH LÔ: mã gốc giữ phần còn lại, mỗi vị
 *    trí thêm sinh một mã xuất nhập mới.
 *
 * Chạy trên CSDL thật (wms, phòng giữ kho VPP), mọi thao tác ghi nằm trong transaction và được rollback.
 */
class VppLocationSplitTest extends TestCase
{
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
                'department' => 'HC-Kho VPP',
                'department_id' => $departmentId,
                'selected_department' => 'HC-Kho VPP',
                'selected_department_id' => $departmentId,
            ],
        ];
    }

    /** Hai định khu thường (không phải Biệt Trữ) mà phòng kho VPP cất được hàng VPP. */
    private function twoLocations(int $departmentId): array
    {
        $ids = DepartmentVpp::locationOptions($departmentId)
            ->filter(fn ($loc) => $loc->zone_type !== 'quarantine')
            ->pluck('id')
            ->take(3)
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (count($ids) < 3) {
            $this->markTestSkipped('Phòng kho VPP chưa có đủ 3 định khu để kiểm thử.');
        }

        return $ids;
    }

    public function test_department_vpp_saves_multiple_locations_in_order(): void
    {
        $dept = $this->storeId();
        [$l1, $l2] = $this->twoLocations($dept);
        $session = $this->sessionOf($dept);

        DB::beginTransaction();

        try {
            $row = DB::table('vpp_department_categories')->where('department_id', $dept)->orderBy('id')->first();
            $this->assertNotNull($row);

            $this->withSession($session)->post('/category/departmentVpp/update', [
                'id' => $row->id,
                'default_location_ids' => [$l2, $l1, $l2],
                'change_reason' => 'Kiểm thử nhiều định khu',
            ])->assertSessionHas('success');

            $saved = DB::table(DepartmentVpp::LOCATION_TABLE)->where('department_category_id', $row->id)
                ->orderBy('sort_order')->pluck('location_id')->map(fn ($id) => (int) $id)->all();
            $this->assertSame([$l2, $l1], $saved);
            $this->assertSame($l2, (int) DB::table('vpp_department_categories')->where('id', $row->id)->value('default_location_id'));

            $listed = DepartmentVpp::rowsOfDepartment($dept)->firstWhere('id', $row->id);
            $this->assertSame([$l2, $l1], array_map(fn ($l) => (int) $l->id, $listed->locations));

            // Trang Danh Mục VPP hiện đủ 2 định khu của dòng
            $codes = DB::table('locations')->whereIn('id', [$l1, $l2])->pluck('code')->all();
            $page = $this->withSession($session)->get('/category/vppCategory')->assertStatus(200);
            foreach ($codes as $code) {
                $page->assertSee($code, false);
            }
            $page->assertSee('name="default_location_ids[]"', false);

            // Định khu ngoài phạm vi phòng -> lỗi validate
            $foreign = (int) DB::table('locations')->whereNotIn('id', DepartmentVpp::locationOptions($dept)->pluck('id'))->value('id');
            if ($foreign) {
                $this->withSession($session)->post('/category/departmentVpp/update', [
                    'id' => $row->id,
                    'default_location_ids' => [$l1, $foreign],
                    'change_reason' => 'Kiểm thử',
                ])->assertSessionHasErrors('default_location_ids.1', null, 'dmUpdateErrors');
            }

            // Bỏ hết định khu
            $this->withSession($session)->post('/category/departmentVpp/update', [
                'id' => $row->id,
                'change_reason' => 'Kiểm thử bỏ định khu',
            ])->assertSessionHas('success');

            $this->assertSame(0, DB::table(DepartmentVpp::LOCATION_TABLE)->where('department_category_id', $row->id)->count());
            $this->assertNull(DB::table('vpp_department_categories')->where('id', $row->id)->value('default_location_id'));
        } finally {
            DB::rollBack();
        }
    }

    public function test_confirm_check_splits_lot_by_location(): void
    {
        $dept = $this->storeId();
        [$l1, $l2, $l3] = $this->twoLocations($dept);
        $session = $this->sessionOf($dept);
        $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        DB::beginTransaction();

        try {
            $categoryId = (int) DepartmentVpp::importCategoryOptions($dept)->first()->id;

            $newLot = function (string $note) use ($session, $categoryId, $dept) {
                $this->withSession($session)->post('/import/vppImport/store', [
                    'category_id' => $categoryId,
                    'amount' => '100',
                    'note' => $note,
                ])->assertSessionHas('success');

                return DB::table('vpp_imports')->where('department_id', $dept)->where('note', $note)->first();
            };

            // Tách 100 -> 60 (mã gốc, l1) + 30 (l2) + 10 (l3)
            $lot = $newLot('KIEM THU TACH LO');
            $this->assertSame(0, (int) $lot->is_checked);

            $response = $this->withSession($session)->withHeaders($ajax)->post('/import/vppImport/confirmCheck', [
                'id' => $lot->id,
                'check_result' => 'passed',
                'batch_no' => 'LO-KT-01',
                'splits' => [
                    ['location_id' => $l1, 'amount' => '999'],   // số của mã gốc server tự tính, bỏ qua
                    ['location_id' => $l2, 'amount' => '30'],
                    ['location_id' => $l3, 'amount' => '10'],
                ],
            ])->assertStatus(200)->assertJson(['success' => true]);

            $this->assertCount(2, $response->json('data.new_rows'));

            $origin = DB::table('vpp_imports')->where('id', $lot->id)->first();
            $this->assertEqualsWithDelta(60.0, (float) $origin->amount, 0.0001);
            $this->assertSame($l1, (int) $origin->location_id);
            $this->assertSame(1, (int) $origin->is_checked);

            $children = DB::table('vpp_imports')
                ->whereIn('id', array_column($response->json('data.new_rows'), 'id'))
                ->orderBy('id')
                ->get();
            $this->assertSame([$l2, $l3], $children->pluck('location_id')->map(fn ($id) => (int) $id)->all());
            $this->assertSame([30.0, 10.0], $children->pluck('amount')->map(fn ($a) => (float) $a)->all());

            foreach ($children as $child) {
                $this->assertNotSame($origin->code, $child->code);
                $this->assertSame(1, (int) $child->is_checked);
                $this->assertSame('passed', $child->check_result);
                $this->assertSame('LO-KT-01', $child->batch_no);
                $this->assertSame((int) $origin->category_id, (int) $child->category_id);
                $this->assertSame($origin->imported_date, $child->imported_date);
                $this->assertStringContainsString(
                    $origin->code,
                    (string) DB::table('vpp_import_histories')->where('vpp_import_id', $child->id)->value('change_note')
                );
            }

            // Tổng số lượng không đổi
            $this->assertEqualsWithDelta(100.0, (float) $origin->amount + $children->sum(fn ($c) => (float) $c->amount), 0.0001);

            // Tách hết số lượng sang vị trí khác -> lỗi, mã gốc phải còn hàng
            $lot2 = $newLot('KIEM THU TACH LO 2');
            $this->withSession($session)->withHeaders($ajax)->post('/import/vppImport/confirmCheck', [
                'id' => $lot2->id,
                'check_result' => 'passed',
                'splits' => [['location_id' => $l1], ['location_id' => $l2, 'amount' => '100']],
            ])->assertStatus(422)->assertJsonValidationErrors(['splits.0.amount']);

            // Trùng vị trí / thiếu số lượng -> lỗi đúng dòng
            $this->withSession($session)->withHeaders($ajax)->post('/import/vppImport/confirmCheck', [
                'id' => $lot2->id,
                'check_result' => 'passed',
                'splits' => [['location_id' => $l1], ['location_id' => $l1, 'amount' => '5'], ['location_id' => $l2]],
            ])->assertStatus(422)->assertJsonValidationErrors(['splits.1.location_id', 'splits.2.amount']);

            $this->assertSame(0, (int) DB::table('vpp_imports')->where('id', $lot2->id)->value('is_checked'));

            // Một vị trí: như trước, không tách, giữ nguyên số lượng
            $this->withSession($session)->withHeaders($ajax)->post('/import/vppImport/confirmCheck', [
                'id' => $lot2->id,
                'check_result' => 'passed',
                'splits' => [['location_id' => $l2, 'amount' => '']],
            ])->assertStatus(200)->assertJson(['success' => true, 'data' => ['new_rows' => []]]);

            $after = DB::table('vpp_imports')->where('id', $lot2->id)->first();
            $this->assertEqualsWithDelta(100.0, (float) $after->amount, 0.0001);
            $this->assertSame($l2, (int) $after->location_id);

            // Trang Nhập VPP vẫn mở được, modal kiểm tra có khối vị trí nhiều dòng
            $this->withSession($session)->get('/import/vppImport')
                ->assertStatus(200)
                ->assertSee('checkLocationOptions', false)
                ->assertSee('js-split-add', false);
        } finally {
            DB::rollBack();
        }
    }
}
