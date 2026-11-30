<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Trip;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $rules = config('seo.indexable')
            ? "User-agent: *\nDisallow: /admin\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($rules)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        $offers = fn (string $model, string $route): array => $model::query()
            ->where('status', 'published')->orderBy('id')->get(['id', 'slug', 'images', 'updated_at'])
            ->map(fn (Trip|Hotel $record): array => [
                'url' => route($route, $record->slug),
                'lastmod' => $record->updated_at?->toAtomString(),
                'images' => collect($record->images ?? [])->map(fn (string $path): string => Storage::disk('public')->url($path))->all(),
            ])->all();

        $pages = [
            ['url' => route('home'), 'lastmod' => null, 'images' => []],
            ['url' => route('home', ['type' => 'hotel']), 'lastmod' => null, 'images' => []],
            ...$offers(Trip::class, 'trips.show'),
            ...$offers(Hotel::class, 'hotels.show'),
            ['url' => route('privacy'), 'lastmod' => null, 'images' => []],
        ];

        return response()->view('seo.sitemap', ['pages' => $pages])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
