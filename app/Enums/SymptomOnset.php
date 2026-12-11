<?php

namespace App\Enums;

/**
 * 問診「症状はいつからですか」の選択肢。
 */
enum SymptomOnset: string
{
    case Today = 'today';
    case WithinWeek = 'within_week';
    case WithinMonth = 'within_month';
    case Longer = 'longer';

    public function label(): string
    {
        return match ($this) {
            self::Today => '今日から',
            self::WithinWeek => '1週間以内',
            self::WithinMonth => '1か月以内',
            self::Longer => '1か月より前から',
        };
    }
}
