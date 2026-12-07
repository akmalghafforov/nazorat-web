<?php

namespace App\Support;

final class Like
{
    /** A "contains" pattern for LIKE/ILIKE in which % and _ typed by the user match literally. */
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }
}
