<x-layouts.guest title="Complete your profile">
    <h1 class="section-title">One more step</h1>
    <p class="mt-2 text-sm text-slate-600">
        Welcome, <strong>{{ auth()->user()->name }}</strong>. The municipality may need to call you about your complaints,
        so please add your mobile number.
    </p>

    <form method="POST" action="{{ route('profile.complete.store') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="phone" class="label">Mobile number</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" required autofocus placeholder="98XXXXXXXX" autocomplete="tel" class="input">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full">Continue</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm text-slate-500 hover:underline">Log out</button>
    </form>
</x-layouts.guest>