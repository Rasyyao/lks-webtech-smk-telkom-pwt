@component('layouts.app', ['title' => 'Enter Access Code'])
    <div class="mx-auto max-w-md rounded-lg border border-school-border bg-white p-6 sm:p-8">
        <p class="text-xs font-semibold text-school-primary">Student Access</p>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark">Enter your access code</h1>
        <p class="mt-2 text-sm leading-relaxed text-school-muted">
            Use the 8-character personal code provided by your coach. This browser remembers your session for 30 days.
        </p>

        <form method="POST" action="{{ route('student.access.store') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="access_code" class="block text-sm font-medium text-school-dark">
                    Access code
                </label>
                <input
                    id="access_code"
                    name="access_code"
                    type="text"
                    value="{{ old('access_code') }}"
                    required
                    autofocus
                    autocomplete="off"
                    placeholder="8-character code"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2.5 font-mono text-base uppercase tracking-widest text-school-dark"
                >
                @error('access_code')
                    <p role="alert" class="mt-2 text-xs font-medium text-school-primary">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-school-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-school-primary-dark"
            >
                Continue to dashboard
            </button>
        </form>
    </div>
@endcomponent
