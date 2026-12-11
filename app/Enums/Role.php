<?php

namespace App\Enums;

/**
 * 利用者の役割。権限の判断は Policy に集約し、ここでは種類だけを定義する。
 */
enum Role: string
{
    case Patient = 'patient';
    case Doctor = 'doctor';

    public function label(): string
    {
        return match ($this) {
            self::Patient => '患者',
            self::Doctor => '医師',
        };
    }
}
