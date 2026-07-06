<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lecturer Evaluation System</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
      body {
        font-family: 'Inter', sans-serif;
      }

      .hero-gradient {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      }

      .card-hover {
        transition: all 0.3s ease;
      }

      .card-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
      }
    </style>
  </head>

  <body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="sticky top-0 z-50 bg-white shadow-lg">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <h1 class="text-2xl font-bold text-gray-800">Lecturer Evaluation System</h1>
            </div>
          </div>

          @if (Route::has('login'))
            <div class="flex items-center space-x-4">
              @auth
                @php
                  $dashboardRoute = match (auth()->user()->role) {
                      'Admin' => route('admin.dashboard'),
                      'Lecturer' => route('lecturer.dashboard'),
                      'Student' => route('student.dashboard'),
                      default => route('dashboard'),
                  };
                @endphp
                <a href="{{ $dashboardRoute }}"
                  class="rounded-lg bg-blue-600 px-4 py-2 text-white transition duration-200 hover:bg-blue-700">
                  {{ auth()->user()->role }} Dashboard
                </a>
              @endauth
            </div>
          @endif
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-gradient relative overflow-hidden">
      <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="text-center">
          <h1 class="mb-6 text-4xl font-bold text-white md:text-6xl">
            Lecturer Evaluation
            <span class="block text-yellow-300">System</span>
          </h1>
          <p class="mx-auto mb-8 max-w-3xl text-xl text-gray-200">
            Streamline your university operations with our comprehensive management platform.
            Manage students, lecturers, courses, and academic processes all in one place.
          </p>
          @guest
            <a href="{{ route('login') }}"
              class="inline-block rounded-lg bg-white px-8 py-3 text-lg font-semibold text-blue-600 transition duration-200 hover:bg-gray-100">
              Get Started
            </a>
          @endguest
        </div>
      </div>

      <!-- Decorative elements -->
      <div class="absolute right-0 top-0 -mr-20 -mt-20">
        <div class="h-40 w-40 rounded-full bg-white opacity-10"></div>
      </div>
      <div class="absolute bottom-0 left-0 -mb-20 -ml-20">
        <div class="h-60 w-60 rounded-full bg-white opacity-5"></div>
      </div>
    </section>

    <!-- Features Section -->
    <section class="bg-white py-16">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-12 text-center">
          <h2 class="mb-4 text-3xl font-bold text-gray-900">System Features</h2>
          <p class="mx-auto max-w-2xl text-gray-600">
            Our comprehensive university management system provides all the tools you need
            to efficiently manage your educational institution.
          </p>
        </div>

        <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
          <!-- Student Management -->
          <div class="card-hover rounded-xl bg-gray-50 p-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-blue-100">
              <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z">
                </path>
              </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold text-gray-900">Student Management</h3>
            <p class="text-gray-600">
              Complete student lifecycle management from enrollment to graduation.
              Track academic progress and manage student records efficiently.
            </p>
          </div>

          <!-- Lecturer Management -->
          <div class="card-hover rounded-xl bg-gray-50 p-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-green-100">
              <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
              </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold text-gray-900">Lecturer Management</h3>
            <p class="text-gray-600">
              Manage faculty members, assign subjects, track teaching loads,
              and oversee academic staff performance and schedules.
            </p>
          </div>

          <!-- Course Management -->
          <div class="card-hover rounded-xl bg-gray-50 p-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-purple-100">
              <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z">
                </path>
              </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold text-gray-900">Course Management</h3>
            <p class="text-gray-600">
              Create and manage academic programs, subjects, and curricula.
              Handle course enrollments and academic planning seamlessly.
            </p>
          </div>

          <!-- Semester Management -->
          <div class="card-hover rounded-xl bg-gray-50 p-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-yellow-100">
              <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold text-gray-900">Semester Planning</h3>
            <p class="text-gray-600">
              Organize academic calendars, manage semester schedules,
              and coordinate academic activities across different terms.
            </p>
          </div>

          <!-- Evaluation System -->
          <div class="card-hover rounded-xl bg-gray-50 p-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-red-100">
              <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                </path>
              </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold text-gray-900">Evaluation System</h3>
            <p class="text-gray-600">
              Comprehensive assessment tools for student evaluations,
              grade management, and academic performance tracking.
            </p>
          </div>

          <!-- Reporting & Analytics -->
          <div class="card-hover rounded-xl bg-gray-50 p-6">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-indigo-100">
              <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 00-2-2z">
                </path>
              </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold text-gray-900">Reports & Analytics</h3>
            <p class="text-gray-600">
              Generate comprehensive reports and gain insights into
              academic performance, enrollment trends, and institutional metrics.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- User Roles Section -->
    <section class="bg-gray-50 py-16">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-12 text-center">
          <h2 class="mb-4 text-3xl font-bold text-gray-900">System Access</h2>
          <p class="mx-auto max-w-2xl text-gray-600">
            Different user roles with tailored access and functionality for optimal workflow management.
          </p>
        </div>

        <div class="grid gap-8 md:grid-cols-3">
          <!-- Admin Portal -->
          <div class="card-hover rounded-xl bg-white p-8 text-center shadow-lg">
            <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100">
              <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                </path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z">
                </path>
              </svg>
            </div>
            <h3 class="mb-3 text-xl font-semibold text-gray-900">Administrator</h3>
            <p class="mb-6 text-gray-600">
              Full system control with user management, system configuration,
              and comprehensive oversight capabilities.
            </p>
            <ul class="space-y-2 text-sm text-gray-500">
              <li>• Manage users and permissions</li>
              <li>• System configuration</li>
              <li>• Generate reports</li>
              <li>• Monitor system activity</li>
            </ul>
          </div>

          <!-- Lecturer Portal -->
          <div class="card-hover rounded-xl bg-white p-8 text-center shadow-lg">
            <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
              <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z">
                </path>
              </svg>
            </div>
            <h3 class="mb-3 text-xl font-semibold text-gray-900">Lecturer</h3>
            <p class="mb-6 text-gray-600">
              Manage courses, track student progress, handle evaluations,
              and coordinate academic activities.
            </p>
            <ul class="space-y-2 text-sm text-gray-500">
              <li>• View teaching assignments</li>
              <li>• Manage student grades</li>
              <li>• Access course materials</li>
              <li>• Track student progress</li>
            </ul>
          </div>

          <!-- Student Portal -->
          <div class="card-hover rounded-xl bg-white p-8 text-center shadow-lg">
            <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-purple-100">
              <svg class="h-8 w-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
              </svg>
            </div>
            <h3 class="mb-3 text-xl font-semibold text-gray-900">Student</h3>
            <p class="mb-6 text-gray-600">
              Access academic information, view grades, manage enrollments,
              and participate in course evaluations.
            </p>
            <ul class="space-y-2 text-sm text-gray-500">
              <li>• View enrolled subjects</li>
              <li>• Access grades and results</li>
              <li>• Submit evaluations</li>
              <li>• Track academic progress</li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    @guest
      <section class="bg-blue-600 py-16">
        <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
          <h2 class="mb-4 text-3xl font-bold text-white">Ready to Get Started?</h2>
          <p class="mx-auto mb-8 max-w-2xl text-xl text-blue-100">
            Join our Lecturer Evaluation System and experience streamlined academic operations.
          </p>
          <a href="{{ route('login') }}"
            class="inline-block rounded-lg bg-white px-8 py-3 text-lg font-semibold text-blue-600 transition duration-200 hover:bg-gray-100">
            Access System
          </a>
        </div>
      </section>
    @endguest

    <!-- Footer -->
    <footer class="bg-gray-800 py-8">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
          <h3 class="mb-2 text-lg font-semibold text-white">Lecturer Evaluation System</h3>
          <p class="text-sm text-gray-400">
            &copy; {{ date('Y') }}Lecturer Evaluation System. All rights reserved.
          </p>
        </div>
      </div>
    </footer>
  </body>

</html>
