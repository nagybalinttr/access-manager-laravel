<?php

namespace App\Shared\Database;

class AlphabeticalOrder
{
    /**
     * Hungarian alphabetical order (ICU): case and accents do not split the
     * list ("a", "Á", "b", "C"), and cs, dz, gy, ... are letters of their own.
     * The database's default collation sorts by byte value on the alpine
     * image: every capital before every small letter, accented letters last.
     */
    private const COLLATION = 'hu-x-icu';

    /**
     * An ORDER BY expression for $column; $column must be a column name
     * written in the code, never user input.
     */
    public static function by(string $column): string
    {
        return $column.' COLLATE "'.self::COLLATION.'"';
    }
}
