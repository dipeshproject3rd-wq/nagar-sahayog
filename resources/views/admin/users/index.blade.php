<x-layouts.app title="Users">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Users</h1>
        <a href="{{ route('admin.users.create') }}" class="btn-primary">+ Add staff member</a>
    </div>

    @if (session('dev_link'))
        <div class="alert-info mb-4 break-all">
            <strong>Development only</strong> (emails go to the log). Open this set-password link in a
            <strong>private/incognito window</strong>:<br>
            <a href="{{ session('dev_link') }}" class="underline">{{ session('dev_link') }}</a>
        </div>
    @endif

    <div class="alert-info mb-4">
        Citizens register themselves (email or Google). Staff and administrator accounts are created here,
        and the person sets their own password from an emailed link. Deactivated users cannot log in. Nothing is deleted.
    </div>

    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-60 flex-1">
            <label for="q" class="label">Search</label>
            <input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Name, email or phone">
        </div>
        <div>
            <label for="role" class="label">Role</label>
            <select id="role" name="role" class="input">
                <option value="">Any</option>
                @foreach (\App\Enums\UserRole::cases() as $role)
                    <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary">Search</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Sign-in</th>
                    <th>Complaints</th>
                    <th>Role and status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <p class="font-medium">{{ $user->name }}</p>
                            <p class="text-xs text-slate-500">Joined {{ $user->created_at->format('d M Y') }}{{ $user->email_verified_at ? '' : ' · email not verified' }}</p>
                        </td>
                        <td class="text-sm">{{ $user->email }}<br>{{ $user->phone ?: 'No phone yet' }}</td>
                        <td class="text-sm">
                            @if ($user->google_id && $user->password)
                                Google + password
                            @elseif ($user->google_id)
                                Google
                            @elseif ($user->password)
                                Password
                            @else
                                <span class="badge bg-amber-100 text-amber-800">Invitation pending</span>
                            @endif

                            @if ($user->isMunicipal() && ! $user->password)
                                <form method="POST" action="{{ route('admin.users.invite', $user) }}" class="mt-1">
                                    @csrf
                                    <button type="submit" class="text-xs text-teal-700 hover:underline">Resend set-password link</button>
                                </form>
                            @endif
                        </td>
                        <td>{{ $user->complaints_count }}</td>
                        <td>
                            @if ($user->is(auth()->user()))
                                <span class="text-sm text-slate-500">{{ $user->role->label() }} (you)</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    @if ($user->isCitizen())
                                        <input type="hidden" name="role" value="citizen">
                                        <span class="text-sm">Citizen</span>
                                    @else
                                        <select name="role" class="input w-auto">
                                            @foreach ([\App\Enums\UserRole::Staff, \App\Enums\UserRole::Admin] as $role)
                                                <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <select name="is_active" class="input w-auto">
                                        <option value="1" @selected($user->is_active)>Active</option>
                                        <option value="0" @selected(! $user->is_active)>Deactivated</option>
                                    </select>
                                    <button type="submit" class="btn-secondary">Save</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @error('role') <p class="field-error mt-2">{{ $message }}</p> @enderror

    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>