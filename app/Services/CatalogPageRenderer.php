<?php

/**
 * Contest Manage /  Catalogue Page Render
 * 
 * Messages are in 🇮🇹 italian, translate into 
 * 
 */
namespace App\Services;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class CatalogPageRenderer
{
    /**
     * Render a Blade catalog page and save it as a static HTML document.
     *
     * @param  string  $template  View name, e.g. catalog.pages.image-centered
     * @param  array<string, mixed>  $data
     */
    public function render(string $template, array $data, string $path): string
    {
        if (!str_starts_with($template, 'catalog.pages.')) {
            throw new InvalidArgumentException('Il template deve appartenere a catalog.pages.');
        }

        $html = view($template, $data)->render();

        Storage::disk('public')->put($path, $html);

        return $path;
    }

    /**
     * Create a simple ordered page manifest for the static viewer.
     *
     * @param  list<string>  $pagePaths  Paths relative to the public storage disk.
     */
    public function writeManifest(array $pagePaths, string $directory): string
    {
        $urls = array_map(
            fn (string $path) => Storage::disk('public')->url($path),
            $pagePaths
        );

        $manifestPath = trim($directory, '/') . '/pages.json';

        Storage::disk('public')->put(
            $manifestPath,
            json_encode($urls, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
        );

        return $manifestPath;
    }
}
