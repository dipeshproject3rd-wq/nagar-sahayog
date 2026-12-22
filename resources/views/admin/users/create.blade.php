<x-layouts.app title="Add staff member">
    <a href="{{ route('admin.users.index') }}" class="text-sm text-teal-700 hover:underline">← Users</a>
    <h1 class="page-title mt-2 mb-6">Add staff member</h1>

    <form method="POST" action="{{ route('admin.users.store') }}" class="card max-w-xl space-y-4">
        @csrf
        <div>
            <label for="name" class="label">Full name *</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="label">Email *</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="label">Mobile number *</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" required placeholder="98XXXXXXXX" class="input">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="role" class="label">Role *</label>
            <select id="role" name="role" class="input" required>
                <option value="staff" @selected(old('role', 'staff') === 'staff')>Municipal staff</option>
                <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
            </select>
            @error('role') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <p class="hint">
            They will receive an email with a link to set their own password. You never see or choose their password.
        </p>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Create account and send link</button>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</x-layouts.app>