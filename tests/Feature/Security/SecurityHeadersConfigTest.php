<?php

/*
 | Browser security headers and third-party fonts (audit F8, 25 Nov 2026),
 | checked against what OWASP ZAP reported for sp3.uis.edu.my.
 |
 |  - nginx drops every server-level add_header inside a location that sets
 |    its own, so /build/ and /storage/ files went out without nosniff, HSTS
 |    or CSP. The headers now live in one snippet included in both places.
 |  - server_tokens off: no nginx version in the Server header.
 |  - HSTS for a year (ASVS 5.0.0 3.4.1). Not includeSubDomains: other
 |    *.uis.edu.my sites may still serve plain HTTP (decided 25 Nov 2026).
 |  - CSP keeps object-src 'none', base-uri 'none', frame-ancestors 'self'
 |    (ASVS 5.0.0 3.4.3). Still Report-Only until checked in a browser.
 |  - Fonts are self-hosted (Vite build), so no external stylesheet needs SRI
 |    or a CSP exception, and no request leaves for Google or Bunny.
 */

function f8File(string $path): string
{
    return file_get_contents(base_path($path));
}

/** Every `location ... { ... }` block of the HTTPS server that sets its own header. */
function f8LocationsWithOwnHeaders(): array
{
    preg_match_all('/location\s[^{]+\{([^{}]*)\}/', f8File('docker/nginx/default.conf'), $m);

    return array_values(array_filter($m[1], fn ($body) => str_contains($body, 'add_header')));
}

it('hides the nginx version', function () {
    expect(f8File('docker/nginx/default.conf'))->toMatch('/^\s*server_tokens\s+off;/m');
});

it('keeps the security headers in one snippet the image ships', function () {
    $snippet = f8File('docker/nginx/security-headers.conf');

    foreach (['X-Content-Type-Options "nosniff"', 'X-Frame-Options', 'Referrer-Policy', 'Strict-Transport-Security', 'Content-Security-Policy'] as $header) {
        expect($snippet)->toContain($header);
    }

    expect(f8File('docker/Dockerfile'))->toContain('docker/nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf');
});

it('sends the security headers on static files too, not only on pages', function () {
    $locations = f8LocationsWithOwnHeaders();

    expect($locations)->not->toBeEmpty();

    foreach ($locations as $body) {
        expect($body)->toContain('include /etc/nginx/snippets/security-headers.conf;');
    }
});

it('sends HSTS for at least one year', function () {
    preg_match('/Strict-Transport-Security\s+"max-age=(\d+)/', f8File('docker/nginx/security-headers.conf'), $m);

    expect($m)->not->toBeEmpty()
        ->and((int) $m[1])->toBeGreaterThanOrEqual(31536000);
});

it('restricts plugins, the base URI and framing in the CSP', function () {
    preg_match('/Content-Security-Policy(?:-Report-Only)?\s+"([^"]+)"/', f8File('docker/nginx/security-headers.conf'), $m);

    expect($m)->not->toBeEmpty()
        ->and($m[1])->toContain("object-src 'none'")
        ->and($m[1])->toContain("base-uri 'none'")
        ->and($m[1])->toContain("frame-ancestors 'self'");
});

it('loads no fonts or stylesheets from other sites', function () {
    $head = f8File('resources/views/partials/head.blade.php');

    expect($head)->not->toContain('fonts.googleapis.com')
        ->and($head)->not->toContain('fonts.gstatic.com')
        ->and($head)->not->toContain('fonts.bunny.net');

    expect(f8File('resources/css/app.css'))
        ->toContain('@fontsource/ibm-plex-sans')
        ->toContain('@fontsource/lora');
});

it('enforces the CSP instead of only reporting it', function () {
    // Report-Only ran in production from Sept to 25 Nov 2026; fonts are now
    // self-hosted, so nothing the policy allows comes from another site.
    $snippet = f8File('docker/nginx/security-headers.conf');

    expect($snippet)->toMatch('/^add_header Content-Security-Policy\s+"/m')
        ->and($snippet)->not->toContain('add_header Content-Security-Policy-Report-Only');
});
