<?php

namespace App\Support;

use Closure;

class BillingPeriod
{
    /**
     * Phân tích chuỗi kỳ thanh toán (hỗ trợ chuẩn MM/YYYY và dữ liệu cũ YYYY-MM).
     *
     * @return array{year: int, month: int, sort_key: int}|null
     */
    public static function parse(string $period): ?array
    {
        $trimmed = trim($period);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(0[1-9]|1[0-2])\/(20\d{2})$/', $trimmed, $m) === 1) {
            $month = (int) $m[1];
            $year = (int) $m[2];

            return [
                'year' => $year,
                'month' => $month,
                'sort_key' => $year * 100 + $month,
            ];
        }

        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $trimmed, $m) === 1) {
            $year = (int) $m[1];
            $month = (int) $m[2];

            return [
                'year' => $year,
                'month' => $month,
                'sort_key' => $year * 100 + $month,
            ];
        }

        return null;
    }

    public static function isValid(string $period): bool
    {
        return self::parse($period) !== null;
    }

    public static function toSortKey(string $period): int
    {
        return self::parse($period)['sort_key'] ?? 0;
    }

    public static function normalize(string $period): string
    {
        $parsed = self::parse($period);
        if (! $parsed) {
            return trim($period);
        }

        return sprintf('%02d/%04d', $parsed['month'], $parsed['year']);
    }

    /**
     * Trả về tất cả biến thể chuỗi của kỳ (MM/YYYY và YYYY-MM) để truy vấn tương thích dữ liệu cũ.
     *
     * @return array<int, string>
     */
    public static function variants(string $period): array
    {
        $trimmed = trim($period);
        $parsed = self::parse($trimmed);
        if (! $parsed) {
            return $trimmed !== '' ? [$trimmed] : [];
        }

        return array_values(array_unique([
            sprintf('%02d/%04d', $parsed['month'], $parsed['year']),
            sprintf('%04d-%02d', $parsed['year'], $parsed['month']),
            $trimmed,
        ]));
    }

    /**
     * Trả về ngày đầu kỳ và cuối kỳ (YYYY-MM-DD) để đối chiếu hiệu lực biểu phí.
     *
     * @return array{start: string, end: string}|null
     */
    public static function periodDateRange(string $period): ?array
    {
        $parsed = self::parse($period);
        if (! $parsed) {
            return null;
        }

        $start = sprintf('%04d-%02d-01', $parsed['year'], $parsed['month']);
        $end = date('Y-m-t', strtotime($start));

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    public static function validationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || ! self::isValid($value)) {
                $fail('Kỳ thanh toán không hợp lệ (định dạng chuẩn MM/YYYY, tháng từ 01 đến 12).');
            }
        };
    }
}
