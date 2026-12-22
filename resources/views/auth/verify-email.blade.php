<x-layouts.guest title="Verify your email">
    <h1 class="section-title">Check your email</h1>
    <p class="mt-2 text-sm text-slate-600">
        We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.
        Click it to activate your account. You can file complaints after verifying.
    </p>

    @if (session('status') === 'verification-link-sent')
        <div class="alert-success mt-4">A new verification link has been sent.</div>
    @endif

    <div class="mt-6 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn-primary">Resend link</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-slate-500 hover:underline">Log out</button>
        </form>
    </div>
</x-layouts.guest>