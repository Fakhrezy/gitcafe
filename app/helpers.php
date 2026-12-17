<?php

if (! function_exists('rupiah')) {
    /** Format rupiah gaya gitcafe: Rp18.000 (product.md §10). */
    function rupiah(int|float|string|null $nominal): string
    {
        return 'Rp' . number_format((float) $nominal, 0, ',', '.');
    }
}
