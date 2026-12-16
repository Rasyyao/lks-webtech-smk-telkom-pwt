@php
    $currentStudent = app(\App\Services\Students\StudentSessionService::class)->current(request());
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LKS Web Technology Training' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-school-surface text-school-dark antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-school-primary text-sm font-bold text-white">
                    LKS
                </span>
                <div>
                    <p class="text-sm font-semibold leading-tight text-school-dark">LKS Web Technology</p>
                    <p class="text-xs text-school-muted">SMK Telkom Purwokerto</p>
                </div>
            </a>

            <nav class="flex flex-wrap items-center gap-4 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-school-dark hover:text-school-primary">
                    Home
                </a>
                <a href="{{ route('student.dashboard') }}" class="font-medium text-school-dark hover:text-school-primary">
                    Dashboard
                </a>
                @if ($currentStudent !== null)
                    <span class="text-school-muted">{{ $currentStudent->name }}</span>
                    <form method="POST" action="{{ route('student.access.logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-school-primary hover:text-school-primary-dark underline">
                            Not you?
                        </button>
                    </form>
                @endif
                <a href="{{ url('/admin') }}" class="text-school-muted hover:text-school-dark">
                    Coach
                </a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
