@component('layouts.app', ['title' => 'Enter Access Code'])
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-school-primary">Student Access</p>
        <h1 class="mt-1 text-xl font-bold text-school-dark">Enter your access code</h1>
        <p class="mt-2 text-sm text-school-muted">
            Use the 8-character personal code given by your coach. This browser will remember you for 30 days.
        </p>

        <form method="POST" action="{{ route('student.access.store') }}" class="mt-6 space-y-4">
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
                    placeholder="e.g. ABCD2345"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-base uppercase tracking-widest text-school-dark focus:border-school-primary focus:outline-none"
                >
                @error('access_code')
                    <p class="mt-2 text-sm text-school-primary">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-school-primary px-4 py-2.5 text-sm font-medium text-white hover:bg-school-primary-dark"
            >
                Continue
            </button>
        </form>
    </div>
@endcomponent
