@php
    $currentStudent = app(\App\Services\Students\StudentSessionService::class)->current(request());
    $swalFlash = [
        'status' => session('status'),
        'generated_code' => null,
        'errors' => $errors->any() ? $errors->all() : [],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LKS Web Technology Training' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/telkom-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/telkom-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-school-surface text-school-dark antialiased">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-school-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
    >
        Skip to main content
    </a>

    <header class="sticky top-0 z-30 border-b border-school-border bg-white/95 backdrop-blur-sm">
        <div class="mx-auto flex w-full max-w-[1920px] flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-3">
                <img
                    src="{{ asset('images/telkom.png') }}"
                    alt="SMK Telkom Purwokerto"
                    width="1000"
                    height="287"
                    class="h-8 w-auto shrink-0 object-contain"
                >
                <span class="hidden h-5 w-px bg-school-border sm:inline-block" aria-hidden="true"></span>
                <span class="hidden text-xs font-semibold tracking-tight text-school-muted sm:inline">LKS Web Technology</span>
            </a>

            <nav aria-label="Primary navigation" class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <a
                    href="{{ route('home') }}"
                    @if (request()->routeIs('home')) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm transition-colors {{ request()->routeIs('home') ? 'bg-school-surface font-semibold text-school-dark ring-1 ring-inset ring-school-border' : 'font-medium text-school-muted hover:bg-school-subtle hover:text-school-dark' }}"
                >
                    Home
                </a>
                <a
                    href="{{ route('home') }}#training-timeline"
                    class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm font-medium text-school-muted transition-colors hover:bg-school-subtle hover:text-school-dark"
                >
                    Timeline
                </a>
                <a
                    href="{{ route('student.dashboard') }}"
                    @if (request()->routeIs('student.dashboard')) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm transition-colors {{ request()->routeIs('student.dashboard') ? 'bg-school-surface font-semibold text-school-dark ring-1 ring-inset ring-school-border' : 'font-medium text-school-muted hover:bg-school-subtle hover:text-school-dark' }}"
                >
                    My Dashboard
                </a>

                @if ($currentStudent !== null)
                    <div class="ml-1 flex items-center gap-2 rounded-md border border-school-border bg-school-subtle px-3 py-1">
                        <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                        <span class="text-xs font-semibold text-school-dark">{{ $currentStudent->name }}</span>
                        <form
                            method="POST"
                            action="{{ route('student.access.logout') }}"
                            class="inline"
                            data-confirm="Switch student access code on this browser?"
                            data-confirm-title="Leave student session"
                            data-confirm-button="Switch code"
                            data-confirm-tone="dark"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-9 items-center rounded px-1.5 text-xs font-semibold text-school-primary underline underline-offset-2 hover:text-school-primary-dark"
                            >
                                Not you?
                            </button>
                        </form>
                    </div>
                @else
                    <a
                        href="{{ route('student.access') }}"
                        class="ml-1 inline-flex min-h-11 items-center rounded-md bg-school-primary px-3.5 text-xs font-semibold text-white transition-colors hover:bg-school-primary-dark"
                    >
                        Enter access code
                    </a>
                @endif

                <a
                    href="{{ url('/admin') }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-3 text-xs font-medium text-school-dark transition-colors hover:bg-school-subtle"
                >
                    Coach
                </a>
            </nav>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-[1920px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-school-border bg-white">
        <div class="mx-auto flex w-full max-w-[1920px] flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-school-muted sm:px-6 lg:px-8">
            <span>SMK Telkom Purwokerto, LKS Web Technology Training</span>
            <span>All times use server time in Asia/Jakarta (WIB)</span>
        </div>
    </footer>

    <script type="application/json" id="swal-flash-data">@json($swalFlash)</script>

    @livewireScripts
</body>
</html>
