<?php

use Livewire\Livewire;

/*
 | nginx rate-limits Livewire's update endpoint (zone=wire) as a backstop
 | against scripts. Livewire 4 moved that endpoint from /livewire/update to
 | /livewire-{hash}/update, where the hash comes from APP_KEY. A location
 | block that still names the old path matches nothing, and the limit is
 | silently gone. This test reads the real nginx config and checks that a
 | rate-limited location covers the URI Livewire actually uses.
 */
it('rate-limits the Livewire update endpoint in the nginx config', function () {
    $conf = file_get_contents(base_path('docker/nginx/default.conf'));

    // Every `location <op> <pattern> { ... limit_req zone=wire ... }` block.
    preg_match_all(
        '/location\s+(=|~\*?)\s+"?([^\s"{]+)"?\s*\{[^}]*limit_req\s+zone=wire\b/s',
        $conf,
        $blocks,
        PREG_SET_ORDER,
    );

    expect($blocks)->not->toBeEmpty('No location block uses limit_req zone=wire.');

    $uri = parse_url(Livewire::getUpdateUri(), PHP_URL_PATH);

    $covered = collect($blocks)->contains(function (array $block) use ($uri) {
        [, $operator, $pattern] = $block;

        if ($operator === '=') {
            return $pattern === $uri;
        }

        $flags = $operator === '~*' ? 'i' : '';

        return preg_match('#' . str_replace('#', '\#', $pattern) . '#' . $flags, $uri) === 1;
    });

    expect($covered)->toBeTrue("No rate-limited nginx location matches Livewire's update URI [{$uri}].");
});
