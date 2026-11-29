<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StorefrontCategories
{
    public static function active(): Collection
    {
        $displayOrder = collect(config('bookverse.categories', []))->pluck('slug')->flip();

        return DB::table('categories')
            ->where('status', 1)
            ->orderBy('category_name')
            ->get(['category_code', 'category_name', 'image_name'])
            ->sortBy(fn ($category) => $displayOrder->get($category->category_code, $displayOrder->count()))
            ->mapWithKeys(fn ($category) => [$category->category_code => [
                'slug' => $category->category_code,
                'name' => $category->category_name,
                'image' => $category->image_name,
            ]]);
    }
}
