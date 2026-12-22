<x-layouts.app title="My profile">
    <h1 class="page-title mb-6">My profile</h1>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card">
            <h2 class="section-title">Profile information</h2>

            @if (session('status') === 'profile-information-updated')
                <div class="alert-success mt-4">Profile saved.</div>
            @endif

            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="name" class="label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', auth()->user()->name) }}" required class="input">
                    @error('name', 'updateProfileInformation') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required class="input">
                    <p class="hint">Changing your email means you must verify it again.</p>
                    @error('email', 'updateProfileInformation') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="label">Mobile number</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" required class="input">
                    @error('phone', 'updateProfileInformation') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-primary">Save</button>
            </form>
        </section>

        @if (auth()->user()->password)
            <section class="card">
                <h2 class="section-title">Change password</h2>

                @if (session('status') === 'password-updated')
                    <div class="alert-success mt-4">Password changed.</div>
                @endif

                <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="current_password" class="label">Current password</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
                        @error('current_password', 'updatePassword') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="new_password" class="label">New password</label>
                        <input id="new_password" name="password" type="password" required autocomplete="new-password" class="input">
                        @error('password', 'updatePassword') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="label">Confirm new password</label>
                        <input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                    </div>
                    <button type="submit" class="btn-primary">Change password</button>
                </form>
            </section>
        @else
            <section class="card">
                <h2 class="section-title">Password</h2>
                <p class="mt-2 text-sm text-slate-600">
                    You sign in with Google, so this account has no password.
                    To also sign in with email and password, log out and use <strong>Forgot password?</strong> on the login page.
                </p>
            </section>
        @endif
    </div>
</x-layouts.app>