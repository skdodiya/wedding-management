<?php

namespace App\Support;

class Money
{
    public static function of(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    public static function add(string $left, string $right): string
    {
        return bcadd(self::of($left), self::of($right), 2);
    }

    public static function sub(string $left, string $right): string
    {
        return bcsub(self::of($left), self::of($right), 2);
    }

    public static function compare(string $left, string $right): int
    {
        return bccomp(self::of($left), self::of($right), 2);
    }
}
