<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Kỳ thống kê dùng chung cho các trang nhóm Thống Kê: hai ô Từ ngày / Đến ngày trên URL
 * (from_date, to_date) + các mốc chọn nhanh. Mặc định là tháng hiện tại.
 */
class StatisticPeriod
{
    /** Từ ngày - đến ngày trên URL; mặc định tháng hiện tại. Đảo lại nếu nhập ngược. */
    public static function fromRequest(Request $request): array
    {
        $from = self::parseDate($request->query('from_date')) ?? Carbon::today()->startOfMonth();
        $to = self::parseDate($request->query('to_date')) ?? Carbon::today()->endOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    }

    /** Khoảng thời gian trọn ngày để whereBetween trên cột timestamp. */
    public static function bounds(array $period): array
    {
        return [Carbon::parse($period['from'])->startOfDay(), Carbon::parse($period['to'])->endOfDay()];
    }

    /** Mốc chọn nhanh, mỗi mốc là trọn kỳ. */
    public static function presets(): array
    {
        $today = Carbon::today();

        return [
            ['label' => 'Tháng này', 'from' => $today->copy()->startOfMonth(), 'to' => $today->copy()->endOfMonth()],
            ['label' => 'Tháng trước', 'from' => $today->copy()->subMonthNoOverflow()->startOfMonth(), 'to' => $today->copy()->subMonthNoOverflow()->endOfMonth()],
            ['label' => 'Quý này', 'from' => $today->copy()->startOfQuarter(), 'to' => $today->copy()->endOfQuarter()],
            ['label' => '6 tháng', 'from' => $today->copy()->subMonthsNoOverflow(5)->startOfMonth(), 'to' => $today->copy()->endOfMonth()],
            ['label' => 'Năm nay', 'from' => $today->copy()->startOfYear(), 'to' => $today->copy()->endOfYear()],
        ];
    }

    private static function parseDate($value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
