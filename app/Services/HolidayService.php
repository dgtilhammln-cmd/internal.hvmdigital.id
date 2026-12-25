<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class HolidayService
{
    public static function getHolidays(?int $year = null): array
    {
        $all = Cache::remember('hvm_id_holidays_v2', 86400 * 7, function () {
            $map = [];
            try {
                $res = Http::timeout(5)->get('https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json');
                if ($res->successful() && is_array($res->json())) {
                    foreach ($res->json() as $k => $v) {
                        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $k) || !is_array($v)) {
                            continue;
                        }
                        $summaries = $v['summary'] ?? [];
                        $title = is_array($summaries) ? implode(', ', array_filter($summaries)) : trim((string) $summaries);
                        if ($title === '') {
                            continue;
                        }
                        $isCuti = stripos($title, 'cuti bersama') !== false;
                        $isHoliday = !empty($v['holiday']) || $isCuti;
                        if ($isHoliday) {
                            $map[$k] = [
                                'name'    => $title,
                                'is_cuti' => $isCuti,
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
            }

            return $map;
        });

        $yr = $year ?: (int) date('Y');
        $fixed = [
            "{$yr}-01-01" => ['name' => 'Tahun Baru Masehi', 'is_cuti' => false],
            "{$yr}-08-17" => ['name' => 'Hari Kemerdekaan RI', 'is_cuti' => false],
            "{$yr}-12-25" => ['name' => 'Hari Raya Natal', 'is_cuti' => false],
        ];

        $merged = array_merge($fixed, $all);
        if ($year !== null) {
            $prefix = $year . '-';
            return array_filter($merged, fn ($k) => str_starts_with((string) $k, $prefix), ARRAY_FILTER_USE_KEY);
        }
        return $merged;
    }
}
