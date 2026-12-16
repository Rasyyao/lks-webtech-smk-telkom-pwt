<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Coach Admin' }} — LKS Training Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-school-surface text-school-dark antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="border-b border-slate-200 bg-white lg:w-64 lg:shrink-0 lg:border-r lg:border-b-0">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-school-primary text-sm font-bold text-white">
                        LKS
                    </span>
                    <div>
                        <p class="text-sm font-semibold leading-tight text-school-dark">Coach Panel</p>
                        <p class="text-xs text-school-muted">SMK Telkom Purwokerto</p>
                    </div>
                </a>
            </div>

            <nav class="flex flex-wrap gap-1 p-3 lg:flex-col">
                <a
                    href="{{ route('admin.dashboard') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Dashboard
                </a>
                <a
                    href="{{ route('admin.students.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.students.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Students
                </a>
                <a
                    href="{{ route('admin.modules.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.modules.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Modules
                </a>
                <a
                    href="{{ route('admin.submissions.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.submissions.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Submissions
                </a>
                <a
                    href="{{ route('admin.leaderboard.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.leaderboard.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Leaderboard
                </a>
                <a
                    href="{{ route('admin.progress.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.progress.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Progress
                </a>
                <a
                    href="{{ route('admin.reports.index') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.reports.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Reports
                </a>
                <a
                    href="{{ route('admin.event-settings.edit') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.event-settings.*') ? 'bg-school-primary text-white' : 'text-school-dark hover:bg-school-surface' }}"
                >
                    Event Settings
                </a>
                <a
                    href="{{ route('home') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-school-muted hover:bg-school-surface hover:text-school-dark"
                >
                    Public Site
                </a>
            </nav>

            <div class="border-t border-slate-200 p-4">
                <p class="truncate text-xs text-school-muted">{{ auth()->user()?->name }}</p>
                <form method="POST" action="{{ route('admin.logout') }}" class="mt-2">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-surface"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </aside>

        <main class="flex-1 px-4 py-6 sm:px-8 lg:py-8">
            <div class="mx-auto max-w-5xl space-y-6">
                @if (session('status'))
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('generated_code'))
                    <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                        <p class="font-semibold">
                            One-time access code for {{ session('generated_code.student_name') }}
                        </p>
                        <p class="mt-1 font-mono text-lg font-bold tracking-widest">
                            {{ session('generated_code.code') }}
                        </p>
                        <p class="mt-1 text-xs text-amber-800">
                            Copy this code now. Only its hash is stored and it will not be shown again.
                        </p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>

    @livewireScripts
</body>
</html>
