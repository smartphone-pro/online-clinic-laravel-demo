<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * 画面表示用の日本語の日付表記。
 */
final class JapaneseDate
{
    /** 例: 12月12日（土） */
    public static function day(CarbonInterface $date): string
    {
        return $date->toImmutable()->settings(['locale' => 'ja'])->isoFormat('M月D日（ddd）');
    }

    /** 例: 2026年12月12日（土） */
    public static function fullDay(CarbonInterface $date): string
    {
        return $date->toImmutable()->settings(['locale' => 'ja'])->isoFormat('YYYY年M月D日（ddd）');
    }

    /** 例: 10:00〜10:30 */
    public static function timeRange(CarbonInterface $from, CarbonInterface $to): string
    {
        return $from->format('H:i').'〜'.$to->format('H:i');
    }
}
