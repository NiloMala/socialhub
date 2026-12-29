<?php

namespace App\Modules\Posts\Services;

/** TID da atproto (atproto.com/specs/tid): 53 bits de microssegundos + 10 bits aleatórios. */
class RecordKey
{
    private const ALPHABET = '234567abcdefghijklmnopqrstuvwxyz';

    public static function generate(): string
    {
        $value = ((int) (microtime(true) * 1_000_000) << 10) | random_int(0, 1023);
        $key = '';

        for ($i = 0; $i < 13; $i++) {
            $key = self::ALPHABET[$value & 31].$key;
            $value >>= 5;
        }

        return $key;
    }
}
