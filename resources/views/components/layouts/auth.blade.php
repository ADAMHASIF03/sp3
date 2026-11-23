<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-canvas">

    {{-- ============ HEADER ============ --}}
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-[78rem] flex-col gap-3 px-5 py-3 sm:min-h-[72px] sm:flex-row sm:items-center sm:justify-between sm:gap-6 sm:px-8">

            <div class="flex min-w-0 items-center gap-3.5">
                <span class="h-10 w-[110px] shrink-0 bg-contain bg-left bg-no-repeat sm:h-11 sm:w-[120px]"
                    style="background-image: url('{{ asset('images/uis-logo.png') }}')"
                    role="img" aria-label="Universiti Islam Selangor"></span>
                    <span class="h-10 w-[110px] shrink-0 bg-contain bg-left bg-no-repeat sm:h-11 sm:w-[120px]"
                    style="background-image: url('{{ asset('images/logo-sp3.png') }}')"
                    role="img" aria-label="e-Soal Selidik (SP3)"></span>
                <span class="h-8 w-px shrink-0 bg-line"></span>
                <p class="min-w-0 truncate text-[13px] font-semibold text-ink dark:text-white">
                    Universiti Islam Selangor
                </p>
            </div>

            <div class="flex flex-col gap-1 text-[12px] text-muted sm:items-end">
                <a href="tel:+60355143000"
                   class="flex items-center gap-1.5 py-0.5 hover:text-ink dark:hover:text-white">
                    <flux:icon.phone variant="micro" class="size-3.5 shrink-0 text-gold-500" />
                    +603-5514 3000
                </a>
                <a href="mailto:pusatpembelajaran@uis.edu.my"
                   class="flex min-w-0 items-center gap-1.5 py-0.5 hover:text-ink dark:hover:text-white">
                    <flux:icon.envelope variant="micro" class="size-3.5 shrink-0 text-gold-500" />
                    <span class="truncate">pusatpembelajaran@uis.edu.my</span>
                </a>
            </div>
        </div>
    </header>

    {{-- ============ MAIN ============ --}}
    <main class="mx-auto w-full max-w-[78rem] flex-1 px-4 py-8 sm:px-8 sm:py-10 lg:py-14">

        <div class="mb-6 text-center sm:mb-7">
            @if (! empty($activeSession))
                <span class="mb-4 inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-1 rounded-2xl border border-success/40 bg-success-tint px-3.5 py-1.5 text-[11.5px] font-semibold text-success sm:rounded-full sm:text-[12px]">
                    <span class="inline-flex items-center gap-2">
                        <span class="size-2 rounded-full bg-success"></span>
                        Penilaian dibuka
                    </span>
                    <span>Semester {{ $activeSession->term }}, {{ $activeSession->academic_year }}</span>
                    @if ($activeSession->end_date)
                        <span>&middot; ditutup {{ \Carbon\Carbon::parse($activeSession->end_date)->format('j M Y') }}</span>
                    @endif
                </span>
            @endif

           <h1 class="mx-auto text-balance font-serif text-[19px] font-semibold leading-[1.3] tracking-[-0.01em] text-ink sm:text-[24px] lg:text-[26px] xl:whitespace-nowrap xl:text-[28px] dark:text-white">
                Selamat datang ke Sistem Penilaian Pengajaran dan Pembelajaran Pensyarah
            </h1>
        </div>

        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-[0_10px_36px_oklch(0.30_0.07_250/0.09)] dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex flex-col lg:grid lg:grid-cols-[1.15fr_1fr]">

                {{-- Sign-in: FIRST on mobile, right column on desktop --}}
                <div class="order-1 flex flex-col justify-center bg-canvas p-5 sm:p-8 lg:order-2 dark:bg-neutral-950/40">
                    {{ $slot }}

                    <p class="mt-5 border-t border-line pt-4 text-[12px] leading-[1.55] text-muted sm:mt-6 dark:border-neutral-800">
                        Maklum balas anda adalah sulit dan dianalisis secara agregat.
                        Sesi akan tamat selepas satu tempoh tidak aktif.
                    </p>
                </div>

                {{-- Image + description: SECOND on mobile, left column on desktop --}}
                <div class="order-2 flex flex-col border-t border-line lg:order-1 lg:border-e lg:border-t-0 dark:border-neutral-800">
                    <img
                        src="{{ asset('images/soal-selidik-banner.jpeg') }}"
                        alt="Sesi pengajaran dan pembelajaran di Universiti Islam Selangor"
                        width="1600" height="1080" loading="lazy" decoding="async"
                        class="h-auto w-full"
                    >

                    <div class="flex flex-col gap-3 p-5 text-[13.5px] leading-[1.7] text-text-2 sm:p-8 sm:text-[14px] dark:text-neutral-300">
                        <p>
                            Soal selidik pengajaran dan pembelajaran merupakan instrumen penilaian
                            berstruktur yang direka bagi mengumpul maklum balas pelajar terhadap
                            keberkesanan proses penyampaian kursus, kaedah pengajaran pensyarah, serta
                            kualiti sumber dan aktiviti pembelajaran yang disediakan.
                        </p>
                        <p>
                            Instrumen ini selaras dengan keperluan
                            <strong class="font-semibold text-ink dark:text-white">Malaysian Qualifications Framework (MQF)</strong>
                            dan amalan
                            <strong class="font-semibold text-ink dark:text-white">Continuous Quality Improvement (CQI)</strong>
                            dalam usaha memastikan pembelajaran berpaksikan hasil (Outcome-Based Education)
                            tercapai mengikut objektif pembelajaran kursus (CLO).
                        </p>
                        <p>
                            Penilaian merangkumi tiga komponen utama &mdash; Pengajaran dan Pembelajaran,
                            Pengujian dan Penilaian, serta Keterampilan dan Profesionalisme. Data dianalisis
                            secara agregat bagi tujuan penambahbaikan berterusan kurikulum.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Manual Pengguna button disabled for now (login page).
        <div class="mt-6 flex justify-center">
            <a href="{{ asset('docs/manual-pengguna.pdf') }}" target="_blank" rel="noopener"
               class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-success px-5 py-3 text-[13px] font-semibold text-white shadow-sm transition hover:opacity-90 sm:w-auto sm:py-2.5">
                <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M9 2a1 1 0 012 0v9.586l2.293-2.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 11.586V2z"/>
                    <path d="M3 15a1 1 0 112 0v1h10v-1a1 1 0 112 0v1a2 2 0 01-2 2H5a2 2 0 01-2-2v-1z"/>
                </svg>
                Manual Pengguna
            </a>
        </div>
        --}}
    </main>

    {{-- ============ FOOTER ============ --}}
    <footer class="border-t border-line bg-ink/95 dark:bg-neutral-950">
        <div class="mx-auto max-w-[78rem] px-5 py-4 text-center text-[12px] leading-[1.5] text-white/75 sm:px-8">
            Dibangunkan oleh Pusat Pembelajaran, Universiti Islam Selangor &middot; {{ date('Y') }}
        </div>
    </footer>

    {{-- Flux toasts (Flux::toast()), and one queued with Toast::next() before a redirect here. --}}
    <flux:toast.group>
        <flux:toast />
    </flux:toast.group>

    @fluxScripts

    @include('partials.flash-toast')
</body>
</html>
