<x-layouts.guest title="Log in">
    <h1 class="section-title">Log in</h1>

    @if (session('status'))
        <div class="alert-success mt-4">{{ session('status') }}</div>
    @endif

    @if (config('services.google.client_id'))
        <a href="{{ route('auth.google') }}" class="btn-secondary mt-6 w-full">Continue with Google</a>
        <p class="hint text-center">For citizens. Staff and administrators use email and password.</p>
        @error('google') <p class="field-error text-center">{{ $message }}</p> @enderror

        <div class="my-6 flex items-center gap-3 text-xs text-slate-400">
            <span class="h-px flex-1 bg-slate-200"></span> or log in with email <span class="h-px flex-1 bg-slate-200"></span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Remember me
        </label>
        <button type="submit" class="btn-primary w-full">Log in</button>
    </form>

    <div class="mt-6 flex justify-between text-sm">
        <a href="{{ route('password.request') }}" class="text-teal-700 hover:underline">Forgot password?</a>
        <a href="{{ route('register') }}" class="text-teal-700 hover:underline">Create an account</a>
    </div>
</x-layouts.guest>