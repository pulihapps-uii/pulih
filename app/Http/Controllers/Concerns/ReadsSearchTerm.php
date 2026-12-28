<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait ReadsSearchTerm
{
    /** Kata kunci dari `?search=`. Nilai yang bukan teks diabaikan. */
    protected function searchTerm(Request $request): string
    {
        $term = $request->query('search');

        return is_string($term) ? Str::limit(Str::squish($term), 100, '') : '';
    }
}
