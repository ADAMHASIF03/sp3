<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ $title ?? config('app.name') }}</title>

{{-- SP3 icons. Browsers use the SVG (sharp at any size) and fall back to the
     .ico; pages with no <head> of their own (a PDF opened in a tab) get
     /favicon.ico automatically. sizes="32x32", not "any": with "any" Chrome
     picks the .ico over the SVG. --}}
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

{{-- Link previews (WhatsApp, Telegram, Teams, Facebook). The image URL must be
     absolute, and the preview only appears for a public address. --}}
<meta name="description" content="Sistem Penilaian Pengajaran dan Pembelajaran Pensyarah, Universiti Islam Selangor.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $title ?? config('app.name') }}">
<meta property="og:description" content="Sistem Penilaian Pengajaran dan Pembelajaran Pensyarah, Universiti Islam Selangor.">
<meta property="og:image" content="{{ asset('images/og-sp3.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">

{{-- Fonts (IBM Plex Sans, Lora) are self-hosted: bundled by Vite from
     @fontsource in resources/css/app.css. No request goes to Google or Bunny,
     and the CSP needs no exception for them (audit F8). --}}

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

