@component('layouts.app', ['title' => 'Coach Sign In'])
    <div class="mx-auto max-w-md rounded-lg border border-school-border bg-white p-6 sm:p-8">
        <p class="text-xs font-semibold text-school-primary">Coach Panel</p>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark">Sign in</h1>
        <p class="mt-1.5 text-sm text-school-muted">Manage modules, student access codes, grading, and reports.</p>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-school-dark">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="email@example.com"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                >
                @error('email')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-school-dark">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                >
            </div>

            <label class="flex min-h-11 items-center gap-2.5 text-sm text-school-muted">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-school-border">
                <span>Keep me signed in</span>
            </label>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-school-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-school-primary-dark"
            >
                Sign in
            </button>
        </form>
    </div>
@endcomponent
