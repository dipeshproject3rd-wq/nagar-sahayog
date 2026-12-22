<x-layouts.guest title="Forgot password">
    <h1 class="section-title">Reset your password</h1>
    <p class="mt-1 text-sm text-slate-500">Enter your email and we will send you a reset link.</p>

    @if (session('status'))
        <div class="alert-success mt-4">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full">Email reset link</button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-teal-700 hover:underline">Back to log in</a></p>
</x-layouts.guest>