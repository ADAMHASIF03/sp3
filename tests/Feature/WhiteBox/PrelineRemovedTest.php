<?php

use Illuminate\Support\Facades\File;

/*
 | Preline UI is gone (23 Nov 2026).
 |
 | The import page was the last view using it (hs-accordion). The UI stack is
 | Flux UI (free) + Livewire PowerGrid + Alpine (bundled with Livewire), so
 | nothing should load Preline's JS, its CSS variants or its hs-* markup.
 */

function prelineOffenders(): array
{
    return collect(File::allFiles(resource_path()))
        ->filter(function ($file) {
            $text = $file->getContents();

            return stripos($text, 'preline') !== false
                || stripos($text, 'HSStaticMethods') !== false
                || preg_match('/\bdata-hs-|\bhs-(accordion|overlay|dropdown|collapse|tab|select|tooltip|carousel|stepper|toggle)/i', $text) === 1;
        })
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();
}

it('has no Preline left in views, JavaScript or CSS', function () {
    expect(prelineOffenders())->toBe([]);
});

it('no longer requires the preline npm package', function () {
    $package = json_decode(File::get(base_path('package.json')), true);

    expect($package['dependencies'] ?? [])->not->toHaveKey('preline')
        ->and($package['devDependencies'] ?? [])->not->toHaveKey('preline');
});
