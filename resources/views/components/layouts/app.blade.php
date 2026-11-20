<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-[var(--skydash-primary-50)] dark:bg-[#232227]">

    @php
        $role = auth()->user()->role;

        // Decide which dashboard route to use
        if ($role === 'Admin') {
            $dashboardRoute = route('admin.dashboard');
        } elseif ($role === 'Lecturer') {
            $dashboardRoute = route('lecturer.dashboard');
        } else {
            $dashboardRoute = route('student.dashboard');
        }
    @endphp

    <!-- =========================
         DESKTOP HEADER
    ========================== -->
    <flux:header
        class="hidden lg:flex border-b-2 bg-white dark:bg-zinc-900"
        style="border-color: var(--brand-100); box-shadow: 0 2px 6px rgba(28, 53, 87, 0.07);"
    >
        <flux:spacer />

        <!-- Desktop User Profile Menu -->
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
                                <span class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-[#9b98ff] dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">
                                    {{ auth()->user()->name }}
                                </span>

                                <span class="truncate text-xs">
                                    {{ auth()->user()->email }}
                                </span>

                                <span class="truncate text-xs text-[#4b49ac] dark:text-[#9b98ff] font-medium">
                                    {{ ucfirst($role) }}
                                </span>
                            </div>

                        </div>

                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item
                        :href="route('settings.profile')"
                        icon="cog"
                        wire:navigate
                    >
                        {{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf

                    <flux:menu.item
                        as="button"
                        type="submit"
                        icon="arrow-right-start-on-rectangle"
                        class="w-full"
                    >
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>

            </flux:menu>

        </flux:dropdown>

    </flux:header>


    <!-- =========================
         SIDEBAR
    ========================== -->
    <flux:sidebar
        sticky
        stashable
        class="skydash-sidebar border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900"
    >

        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        <!-- Logo -->
        <a
            href="{{ $dashboardRoute }}"
            class="me-5 flex items-center space-x-2 rtl:space-x-reverse"
            wire:navigate
        >
            <x-app-logo />
        </a>


        <!-- =========================
             ADMIN MENU
        ========================== -->
        @if ($role === 'Admin')

            <!-- Dashboard -->
            <flux:navlist.group class="grid">

                <flux:navlist.item
                    icon="home"
                    :href="route('admin.dashboard')"
                    :current="request()->routeIs('admin.dashboard')"
                    wire:navigate
                >
                    {{ __('Dashboard') }}
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Academic Data -->
            <flux:navlist.group
                expandable
                icon="academic-cap"
                heading="Academic Data"
                :expanded="request()->routeIs(
                    'admin.faculty.*',
                    'admin.department.*',
                    'admin.programme.*',
                    'admin.courses.*',
                    'admin.academic-session.*',
                    'admin.lecturer.*',
                    'admin.student.*'
                )"
            >

                <flux:navlist.item
                    icon="building-library"
                    :href="route('admin.faculty.list')"
                    :current="request()->routeIs('admin.faculty.*')"
                    wire:navigate
                >
                    Faculty
                </flux:navlist.item>

                <flux:navlist.item
                    icon="rectangle-group"
                    :href="route('admin.department.list')"
                    :current="request()->routeIs('admin.department.*')"
                    wire:navigate
                >
                    Department
                </flux:navlist.item>

                <flux:navlist.item
                    icon="circle-stack"
                    :href="route('admin.programme.list')"
                    :current="request()->routeIs('admin.programme.*')"
                    wire:navigate
                >
                    Programme
                </flux:navlist.item>

                <flux:navlist.item
                    icon="book-open-text"
                    :href="route('admin.courses.list')"
                    :current="request()->routeIs('admin.courses.*')"
                    wire:navigate
                >
                    Courses
                </flux:navlist.item>

                <flux:navlist.item
                    icon="calendar-date-range"
                    :href="route('admin.academic-session.list')"
                    :current="request()->routeIs('admin.academic-session.*')"
                    wire:navigate
                >
                    Academic Session
                </flux:navlist.item>

                <flux:navlist.item
                    icon="academic-cap"
                    :href="route('admin.lecturer.list')"
                    :current="request()->routeIs('admin.lecturer.*')"
                    wire:navigate
                >
                    Lecturers
                </flux:navlist.item>

                <flux:navlist.item
                    icon="users"
                    :href="route('admin.student.list')"
                    :current="request()->routeIs('admin.student.*')"
                    wire:navigate
                >
                    Student
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Data Import -->
            <flux:navlist.group
                expandable
                icon="arrow-up-tray"
                heading="Data Import"
                :expanded="request()->routeIs('admin.import.*')"
            >

                <flux:navlist.item
                    icon="arrow-up-tray"
                    :href="route('admin.import.csv')"
                    :current="request()->routeIs('admin.import.csv')"
                    wire:navigate
                >
                    Import CSV
                </flux:navlist.item>

                <flux:navlist.item
                    icon="circle-stack"
                    :href="route('admin.import.clic')"
                    :current="request()->routeIs('admin.import.clic')"
                    wire:navigate
                >
                    Fetch from CLiC
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Report -->
            <flux:navlist.group
                expandable
                icon="clipboard-document-list"
                heading="Report"
                :expanded="request()->routeIs('admin.report.*')"
            >

                <flux:navlist.item
                    icon="clipboard-document-list"
                    :href="route('admin.report.list')"
                    :current="request()->routeIs('admin.report.*')"
                    wire:navigate
                >
                    Evaluation Report
                </flux:navlist.item>

            </flux:navlist.group>
        
            <!-- Help Desk -->
            <flux:navlist.group
                expandable
                icon="lifebuoy"
                heading="Help Desk"
                :expanded="request()->routeIs('admin.help.*')"
            >
                <flux:navlist.item icon="book-open" :href="route('admin.help.manual')" target="_blank">
                    Manual Book
                </flux:navlist.item>

            <flux:navlist.item
                icon="video-camera"
                :href="route('admin.help.video')"
                :current="request()->routeIs('admin.help.video')"
                wire:navigate
            >
                Manual Video
            </flux:navlist.item>   
            </flux:navlist.group>
        @endif


        <!-- =========================
             LECTURER MENU
        ========================== -->
        @if ($role === 'Lecturer')

            <!-- Dashboard -->
            <flux:navlist.group class="grid">

                <flux:navlist.item
                    icon="home"
                    :href="route('lecturer.dashboard')"
                    :current="request()->routeIs('lecturer.dashboard')"
                    wire:navigate
                >
                    {{ __('Dashboard') }}
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Current Subject -->
            <flux:navlist.group class="grid">

                <flux:navlist.item
                    icon="book-open-text"
                    :href="route('lecturer.teaching-assignment')"
                    :current="request()->routeIs('lecturer.teaching-assignment')"
                    wire:navigate
                >
                    {{ 'Current Subject' }}
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Department Reports (appointed HOD only — granted by admin) -->
            @if (auth()->user()->isDepartmentHead())

                <flux:navlist.group class="grid">

                    <flux:navlist.item
                        icon="clipboard-document-list"
                        :href="route('lecturer.department-reports')"
                        :current="request()->routeIs('lecturer.department-report*')"
                        wire:navigate
                    >
                        {{ 'Department Reports' }}
                    </flux:navlist.item>

                </flux:navlist.group>

            @endif


            <!-- Faculty Reports -->
            @if (auth()->user()->isFacultyReportViewer())

                <flux:navlist.group class="grid">

                    <flux:navlist.item
                        icon="clipboard-document-list"
                        :href="route('lecturer.faculty-reports')"
                        :current="request()->routeIs('lecturer.faculty-reports*')"
                        wire:navigate
                    >
                        {{ 'Faculty Reports' }}
                    </flux:navlist.item>

                </flux:navlist.group>

            @endif


            <!-- Help Desk -->
            <flux:navlist.group
                expandable
                icon="lifebuoy"
                heading="Help Desk"
                :expanded="request()->routeIs('lecturer.help.*')"
            >

                <flux:navlist.item
                    icon="envelope"
                    :href="route('lecturer.help.contact')"
                    :current="request()->routeIs('lecturer.help.contact')"
                    wire:navigate
                >
                    Contact Us
                </flux:navlist.item>

                <flux:navlist.item icon="book-open" :href="route('lecturer.help.manual')" target="_blank">
                    Manual Book
                </flux:navlist.item>

                <flux:navlist.item
                    icon="video-camera"
                    :href="route('lecturer.help.video')"
                    :current="request()->routeIs('lecturer.help.video')"
                    wire:navigate
                >
                    Manual Video
                </flux:navlist.item>

                <flux:navlist.item
                    icon="question-mark-circle"
                    :href="route('lecturer.help.faqs')"
                    :current="request()->routeIs('lecturer.help.faqs')"
                    wire:navigate
                >
                    FAQs
                </flux:navlist.item>

            </flux:navlist.group>

        @endif


        <!-- =========================
             STUDENT MENU
        ========================== -->
        @if ($role === 'Student')

            <!-- Dashboard -->
            <flux:navlist.group class="grid">

                <flux:navlist.item
                    icon="home"
                    :href="route('student.dashboard')"
                    :current="request()->routeIs('student.dashboard')"
                    wire:navigate
                >
                    {{ __('Dashboard') }}
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Evaluate -->
            <flux:navlist.group class="grid">

                <flux:navlist.item
                    icon="book-open-text"
                    :href="route('student.evaluatelist')"
                    :current="request()->routeIs('student.evaluatelist')"
                    wire:navigate
                >
                    {{ 'Evaluate' }}
                </flux:navlist.item>

            </flux:navlist.group>


            <!-- Help Desk -->
            <flux:navlist.group
                expandable
                icon="lifebuoy"
                heading="Help Desk"
                :expanded="request()->routeIs('student.help.*')"
            >

                <flux:navlist.item
                    icon="envelope"
                    :href="route('student.help.contact')"
                    :current="request()->routeIs('student.help.contact')"
                    wire:navigate
                >
                    Contact Us
                </flux:navlist.item>

                <flux:navlist.item icon="book-open" :href="route('student.help.manual')" target="_blank">
                    Manual Book
                </flux:navlist.item>

                <flux:navlist.item
                    icon="video-camera"
                    :href="route('student.help.video')"
                    :current="request()->routeIs('student.help.video')"
                    wire:navigate
                >
                    Manual Video
                </flux:navlist.item>

                <flux:navlist.item
                    icon="question-mark-circle"
                    :href="route('student.help.faqs')"
                    :current="request()->routeIs('student.help.faqs')"
                    wire:navigate
                >
                    FAQs
                </flux:navlist.item>

            </flux:navlist.group>

        @endif


        <flux:spacer />


        <!-- =========================
             MOBILE USER MENU
        ========================== -->
        <flux:dropdown
            class="lg:hidden"
            position="top"
            align="start"
        >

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

                                <span class="truncate font-semibold">
                                    {{ auth()->user()->name }}
                                </span>

                                <span class="truncate text-xs">
                                    {{ auth()->user()->email }}
                                </span>

                            </div>

                        </div>

                    </div>

                </flux:menu.radio.group>


                <flux:menu.separator />


                <flux:menu.radio.group>

                    <flux:menu.item
                        :href="route('settings.profile')"
                        icon="cog"
                        wire:navigate
                    >
                        {{ __('Settings') }}
                    </flux:menu.item>

                </flux:menu.radio.group>


                <flux:menu.separator />


                <form method="POST" action="{{ route('logout') }}" class="w-full">

                    @csrf

                    <flux:menu.item
                        as="button"
                        type="submit"
                        icon="arrow-right-start-on-rectangle"
                        class="w-full"
                    >
                        {{ __('Log Out') }}
                    </flux:menu.item>

                </form>

            </flux:menu>

        </flux:dropdown>

    </flux:sidebar>


    <!-- =========================
         MOBILE HEADER
    ========================== -->
    <flux:header class="lg:hidden">

        <flux:sidebar.toggle
            class="lg:hidden"
            icon="bars-2"
            inset="left"
        />

        <flux:spacer />

    </flux:header>


    <!-- =========================
         MAIN CONTENT
    ========================== -->
    <flux:main>
        {{ $slot }}
    </flux:main>


    {{-- Flux toasts (Flux::toast()). @persist keeps them on screen across wire:navigate. --}}
    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts

    {{-- livewire-toaster: still used by pages not yet moved to Flux::toast(). Remove when none are left. --}}
    <x-toaster-hub />

</body>
</html>