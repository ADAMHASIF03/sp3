{{-- resources/views/components/app-logo-icon.blade.php --}}
<img src="{{ asset('images/logo-sp3.png') }}"
     alt="{{ config('app.name') }}"
     {{ $attributes->merge(['class' => 'h-8 w-auto shrink-0 object-contain']) }}>
