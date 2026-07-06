<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>

    <body class="min-h-screen bg-[var(--skydash-primary-50)] dark:bg-indigo-900/20">

        @php
        // Decide which dashboard route to use
        if (auth()->user()->role === 'Admin') {
            $dashboardRoute = route('admin.dashboard');
            $dashboardCurrent = request()->routeIs('admin.dashboard');
        } elseif (auth()->user()->role === 'Lecturer') {
            $dashboardRoute = route('lecturer.dashboard');
            $dashboardCurrent = request()->routeIs('lecturer.dashboard');
        } else {
            $dashboardRoute = route('student.dashboard');
            $dashboardCurrent = request()->routeIs('student.dashboard');
        }

        $role = auth()->user()->role;
        @endphp

        <!-- Clean Header - Desktop Only (Profile Only) -->
        <flux:header class="hidden lg:flex border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:spacer />

            <!-- Desktop Profile Menu in Header -->
            <flux:dropdown position="top" align="end">
                <flux:profile
                    class="cursor-pointer"
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                    <span class="truncate text-xs text-blue-600 font-medium">{{ ucfirst($role) }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        <!-- Sidebar - Handles ALL Navigation -->
        <flux:sidebar sticky stashable class="skydash-sidebar border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <!-- Logo/Brand -->
            <a href="{{ $dashboardRoute }}" class="me-5 flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
                <x-app-logo />
            </a>

            <!-- Role-Based Navigation -->
            @if ($role === 'Admin')
                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="building-library" :href="route('admin.Faculty.Facultylist')" :current="request()->routeIs('admin.Faculty.Facultylist')" wire:navigate>
                        {{ 'Faculty' }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="circle-stack" :href="route('admin.Course.Courselist')" :current="request()->routeIs('admin.Course.Courselist')" wire:navigate>
                        {{ 'Courses' }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="book-open-text" :href="route('admin.subject.Subjectlist')" :current="request()->routeIs('admin.subject.Subjectlist')" wire:navigate>
                        {{ 'Subjects' }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="academic-cap" :href="route('admin.Lecturer.Lecturerlist')" :current="request()->routeIs('admin.Lecturer.Lecturerlist')" wire:navigate>
                        {{ 'Lecturer' }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="users" :href="route('admin.student.studentlist')" :current="request()->routeIs('admin.student.studentlist')" wire:navigate>
                        {{ 'Student' }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="calendar-date-range" :href="route('admin.semester.semesterlist')" :current="request()->routeIs('admin.semester.semesterlist')" wire:navigate>
                        {{ 'Semester' }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="clipboard-document-list" :href="route('admin.report.reportlist')" :current="request()->routeIs('admin.report.reportlist')" wire:navigate>
                        {{ 'Report' }}
                    </flux:navlist.item>
                </flux:navlist.group>
            @endif

            @if ($role === 'Lecturer')
                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="home" :href="route('lecturer.dashboard')" :current="request()->routeIs('lecturer.dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="book-open-text" :href="route('lecturer.teaching-assignment')" :current="request()->routeIs('lecturer.teaching-assignment')" wire:navigate>
                        {{ 'Current Subject' }}
                    </flux:navlist.item>
                </flux:navlist.group>
            @endif

            @if ($role === 'Student')
                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="home" :href="route('student.dashboard')" :current="request()->routeIs('student.dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="book-open-text" :href="route('student.evaluatelist')" :current="request()->routeIs('student.Evaluatelist')" wire:navigate>
                        {{ 'Evaluate' }}
                    </flux:navlist.item>
                </flux:navlist.group>
            @endif

            <flux:spacer />

            <!-- User Profile in Sidebar (Mobile + Desktop fallback) -->
            <flux:dropdown class="lg:hidden" position="top" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon:trailing="chevrons-up-down"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                    <span class="truncate text-xs text-blue-600 font-medium">{{ ucfirst($role) }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile Header - Shows Profile & Sidebar Toggle -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <!-- Mobile Profile Menu in Header -->
            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                    <span class="truncate text-xs text-blue-600 font-medium">{{ ucfirst($role) }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        <!-- Main Content -->
        {{ $slot }}

        @fluxScripts
        <x-toaster-hub />
    </body>
</html>
