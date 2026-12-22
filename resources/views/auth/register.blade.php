<x-layouts.guest title="Create account">
    <h1 class="section-title">Create a citizen account</h1>
    <p class="mt-1 text-sm text-slate-500">You need an account to report and track complaints.</p>

    @if (config('services.google.client_id'))
        <a href="{{ route('auth.google') }}" class="btn-secondary mt-6 w-full">Continue with Google</a>

        <div class="my-6 flex items-center gap-3 text-xs text-slate-400">
            <span class="h-px flex-1 bg-slate-200"></span> or register with email <span class="h-px flex-1 bg-slate-200"></span>
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4 {{ config('services.google.client_id') ? '' : 'mt-6' }}">
        @csrf
        <div>
            <label for="name" class="label">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="label">Mobile number</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" required placeholder="98XXXXXXXX" autocomplete="tel" class="input">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
            <p class="hint">At least 8 characters with letters and numbers.</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>
        <button type="submit" class="btn-primary w-full">Create account</button>
    </form>

    <p class="mt-6 text-center text-sm">
        Already registered? <a href="{{ route('login') }}" class="text-teal-700 hover:underline">Log in</a>
    </p>
</x-layouts.guest>