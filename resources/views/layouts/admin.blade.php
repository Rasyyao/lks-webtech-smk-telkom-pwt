@php
    $navGroups = [
        'Operations' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => request()->routeIs('admin.dashboard')],
            ['label' => 'Submissions', 'route' => 'admin.submissions.index', 'active' => request()->routeIs('admin.submissions.*')],
            ['label' => 'Modules', 'route' => 'admin.modules.index', 'active' => request()->routeIs('admin.modules.*')],
            ['label' => 'Timeline', 'route' => 'admin.timeline.index', 'active' => request()->routeIs('admin.timeline.*')],
            ['label' => 'Worker Monitor', 'route' => 'admin.worker.index', 'active' => request()->routeIs('admin.worker.*')],
        ],
        'Evaluation' => [
            ['label' => 'Leaderboard', 'route' => 'admin.leaderboard.index', 'active' => request()->routeIs('admin.leaderboard.*')],
            ['label' => 'Progress', 'route' => 'admin.progress.index', 'active' => request()->routeIs('admin.progress.*')],
            ['label' => 'Reports', 'route' => 'admin.reports.index', 'active' => request()->routeIs('admin.reports.*')],
        ],
        'Configuration' => [
            ['label' => 'Students', 'route' => 'admin.students.index', 'active' => request()->routeIs('admin.students.*')],
            ['label' => 'Event Settings', 'route' => 'admin.event-settings.edit', 'active' => request()->routeIs('admin.event-settings.*')],
        ],
    ];

    $navbarWorker = app(\App\Services\Grading\WorkerStatusService::class)->status();
    $navbarTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
    $navbarWibDate = now()->timezone($navbarTimezone)->format('D, j M Y');

    $swalFlash = [
        'status' => session('status'),
        'generated_code' => session('generated_code'),
        'errors' => $errors->any() ? $errors->all() : [],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Coach Panel' }} | LKS Training Platform</title>
    <link rel="icon" type="image/png" href="{{ asset('images/telkom-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/telkom-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-school-surface text-school-dark antialiased">
    <a
        href="#admin-main"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-school-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
    >
        Skip to main content
    </a>

    <div class="min-h-screen lg:flex">
        {{-- Desktop Sidebar --}}
        <aside class="hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-school-border lg:bg-white">
            <div class="flex h-16 items-center border-b border-school-border px-5">
                <a href="{{ route('admin.dashboard') }}" class="flex min-h-11 items-center gap-2.5">
                    <img
                        src="{{ asset('images/telkom.png') }}"
                        alt="SMK Telkom Purwokerto"
                        width="1000"
                        height="287"
                        class="h-7 w-auto shrink-0 object-contain"
                    >
                    <span class="h-4 w-px bg-school-border" aria-hidden="true"></span>
                    <span class="text-xs font-semibold leading-none text-school-muted">Coach</span>
                </a>
            </div>

            <nav aria-label="Coach navigation" class="flex-1 space-y-6 overflow-y-auto px-4 py-6">
                @foreach ($navGroups as $groupLabel => $items)
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-school-muted">{{ $groupLabel }}</p>
                        <ul class="mt-2 space-y-1">
                            @foreach ($items as $item)
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($item['active']) aria-current="page" @endif
                                        class="flex min-h-10 items-center justify-between rounded-md px-3 py-2 text-sm transition-colors {{ $item['active']
                                            ? 'bg-school-surface font-semibold text-school-dark ring-1 ring-inset ring-school-border'
                                            : 'font-medium text-school-muted hover:bg-school-subtle hover:text-school-dark' }}"
                                    >
                                        <span>{{ $item['label'] }}</span>
                                        @if ($item['active'])
                                            <span class="h-1.5 w-1.5 rounded-full bg-school-primary" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-school-border p-4">
                <a
                    href="{{ route('home') }}"
                    class="flex min-h-10 items-center justify-between rounded-md border border-school-border bg-school-subtle px-3 py-2 text-xs font-semibold text-school-dark transition-colors hover:bg-school-surface"
                >
                    <span>Open Public Portal</span>
                    <span class="text-school-muted" aria-hidden="true">&nearr;</span>
                </a>
            </div>
        </aside>

        {{-- Right Workspace Column with Sticky Top Navbar --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-school-border bg-white/95 backdrop-blur-sm">
                <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-8 lg:px-10">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            id="admin-menu-trigger"
                            aria-expanded="false"
                            aria-controls="admin-mobile-nav"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md border border-school-border bg-white px-3 text-sm font-medium text-school-dark hover:bg-school-surface lg:hidden"
                        >
                            <span>Menu</span>
                        </button>

                        <div class="flex min-w-0 items-center gap-2 text-sm">
                            <a href="{{ route('admin.dashboard') }}" class="hidden font-medium text-school-muted hover:text-school-dark sm:inline">
                                Coach Panel
                            </a>
                            <span class="hidden text-school-border sm:inline" aria-hidden="true">/</span>
                            <span class="truncate font-semibold text-school-dark">{{ $title ?? 'Dashboard' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 sm:gap-3">
                        <span class="hidden text-xs font-medium text-school-muted xl:inline">
                            {{ $navbarWibDate }} (WIB)
                        </span>

                        <a
                            href="{{ route('admin.worker.index') }}"
                            class="hidden items-center gap-2 rounded-md border border-school-border bg-school-subtle px-3 py-1.5 text-xs transition-colors hover:border-school-dark md:inline-flex"
                        >
                            <span class="h-2 w-2 rounded-full {{ $navbarWorker['online'] ? 'bg-emerald-600' : 'bg-school-primary' }}" aria-hidden="true"></span>
                            <span class="font-semibold text-school-dark">Grader: {{ $navbarWorker['online'] ? 'Online' : 'Offline' }}</span>
                            <span class="tabular-nums text-school-muted">({{ $navbarWorker['waiting_count'] }}q)</span>
                        </a>

                        <a
                            href="{{ route('admin.modules.create') }}"
                            class="hidden min-h-10 items-center rounded-md bg-school-primary px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-school-primary-dark sm:inline-flex"
                        >
                            + New module
                        </a>

                        <div class="hidden h-5 w-px bg-school-border sm:block" aria-hidden="true"></div>

                        <div class="hidden items-center gap-2.5 sm:flex">
                            <div class="text-right">
                                <p class="text-xs font-semibold leading-none text-school-dark">{{ auth()->user()?->name }}</p>
                                <p class="mt-0.5 text-[11px] leading-none text-school-muted">Coach</p>
                            </div>
                            <form
                                method="POST"
                                action="{{ route('admin.logout') }}"
                                data-confirm="Sign out from the Coach Panel?"
                                data-confirm-title="Sign out"
                                data-confirm-button="Sign out"
                                data-confirm-tone="dark"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark transition-colors hover:bg-school-surface"
                                >
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <div id="admin-mobile-backdrop" class="fixed inset-0 z-40 hidden bg-school-dark/40 lg:hidden" aria-hidden="true"></div>

            <aside
                id="admin-mobile-nav"
                aria-label="Mobile coach navigation"
                class="fixed inset-y-0 left-0 z-50 hidden w-72 max-w-[85vw] flex-col border-r border-school-border bg-white shadow-xl lg:hidden"
            >
                <div class="flex h-16 items-center justify-between border-b border-school-border px-5">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <img
                            src="{{ asset('images/telkom.png') }}"
                            alt="SMK Telkom Purwokerto"
                            width="1000"
                            height="287"
                            class="h-7 w-auto shrink-0 object-contain"
                        >
                        <span class="h-4 w-px bg-school-border" aria-hidden="true"></span>
                        <span class="text-xs font-semibold text-school-muted">Coach</span>
                    </a>
                    <button
                        type="button"
                        id="admin-menu-close"
                        class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-medium text-school-muted hover:bg-school-surface hover:text-school-dark"
                    >
                        Close
                    </button>
                </div>

                <nav class="flex-1 space-y-5 overflow-y-auto px-4 py-5">
                    @foreach ($navGroups as $groupLabel => $items)
                        <div>
                            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-school-muted">{{ $groupLabel }}</p>
                            <ul class="mt-2 space-y-1">
                                @foreach ($items as $item)
                                    <li>
                                        <a
                                            href="{{ route($item['route']) }}"
                                            @if ($item['active']) aria-current="page" @endif
                                            class="flex min-h-11 items-center justify-between rounded-md px-3 py-2 text-sm {{ $item['active']
                                                ? 'bg-school-surface font-semibold text-school-dark ring-1 ring-inset ring-school-border'
                                                : 'font-medium text-school-muted hover:bg-school-subtle hover:text-school-dark' }}"
                                        >
                                            <span>{{ $item['label'] }}</span>
                                            @if ($item['active'])
                                                <span class="h-1.5 w-1.5 rounded-full bg-school-primary" aria-hidden="true"></span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </nav>

                <div class="space-y-2 border-t border-school-border p-4">
                    <a href="{{ route('home') }}" class="flex min-h-11 items-center rounded-md px-3 text-sm font-medium text-school-muted hover:bg-school-subtle hover:text-school-dark">
                        Public Site
                    </a>
                    <form
                        method="POST"
                        action="{{ route('admin.logout') }}"
                        data-confirm="Sign out from the Coach Panel?"
                        data-confirm-title="Sign out"
                        data-confirm-button="Sign out"
                        data-confirm-tone="dark"
                    >
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center justify-center rounded-md border border-school-border bg-white px-3 text-sm font-medium text-school-dark hover:bg-school-surface">
                            Sign out ({{ auth()->user()?->name }})
                        </button>
                    </form>
                </div>
            </aside>

            <main id="admin-main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-7">
                <div class="mx-auto w-full max-w-[1920px] space-y-8">
                    @if (session('status'))
                        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('generated_code'))
                        <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950">
                            <p class="font-semibold">
                                One-time access code for {{ session('generated_code.student_name') }}
                            </p>
                            <p class="mt-2 font-mono text-xl font-bold tracking-widest text-school-dark">
                                {{ session('generated_code.code') }}
                            </p>
                            <p class="mt-1.5 text-xs text-amber-900">
                                Copy this code now. Only its hash is stored and it will not be shown again.
                            </p>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-900">
                            <p class="font-semibold">Please fix the following:</p>
                            <ul class="mt-1.5 list-disc space-y-1 pl-5">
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
    </div>

    <script type="application/json" id="swal-flash-data">@json($swalFlash)</script>

    <script>
        (function () {
            const trigger = document.getElementById('admin-menu-trigger');
            const closeBtn = document.getElementById('admin-menu-close');
            const drawer = document.getElementById('admin-mobile-nav');
            const backdrop = document.getElementById('admin-mobile-backdrop');

            if (!trigger || !drawer || !backdrop) return;

            const openDrawer = () => {
                drawer.classList.remove('hidden');
                drawer.classList.add('flex');
                backdrop.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                closeBtn?.focus();
            };

            const closeDrawer = () => {
                drawer.classList.add('hidden');
                drawer.classList.remove('flex');
                backdrop.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.focus();
            };

            trigger.addEventListener('click', openDrawer);
            closeBtn?.addEventListener('click', closeDrawer);
            backdrop.addEventListener('click', closeDrawer);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !drawer.classList.contains('hidden')) {
                    closeDrawer();
                }
            });
        })();
    </script>

    @livewireScripts
</body>
</html>
