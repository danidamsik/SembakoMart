<?php

namespace App\Support;

class CodeGenerator
{
    public static function next(string $prefix, ?string $lastCode, int $padding = 4): string
    {
        $next = $lastCode ? ((int) substr($lastCode, -$padding)) + 1 : 1;

        return $prefix.str_pad((string) $next, $padding, '0', STR_PAD_LEFT);
    }
}
