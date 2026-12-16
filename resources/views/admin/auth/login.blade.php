@component('layouts.app', ['title' => 'Coach Sign In'])
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-school-primary">Coach Panel</p>
        <h1 class="mt-1 text-xl font-bold text-school-dark">Sign in</h1>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-4">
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
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
                >
                @error('email')
                    <p class="mt-1 text-xs text-school-primary">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-school-dark">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-sm text-school-muted">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
                Remember me
            </label>

            <button
                type="submit"
                class="w-full rounded-lg bg-school-primary px-4 py-2.5 text-sm font-medium text-white hover:bg-school-primary-dark"
            >
                Sign in
            </button>
        </form>
    </div>
@endcomponent
