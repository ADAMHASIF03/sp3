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

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

