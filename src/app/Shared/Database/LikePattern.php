<?php

namespace App\Shared\Database;

class LikePattern
{
    /**
     * A LIKE pattern that matches values containing $value. The wildcards
     * %, _ and the escape character \ in $value match themselves.
     */
    public static function contains(string $value): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value).'%';
    }
}
