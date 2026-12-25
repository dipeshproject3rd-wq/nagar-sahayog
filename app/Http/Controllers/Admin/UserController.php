<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like));
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->withCount('complaints')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    /** Create a staff or admin account. The person sets their own password from an emailed link. */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => preg_replace('/\D+/', '', (string) $request->input('phone')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^(97|98)\d{8}$/'],
            'role' => ['required', Rule::in([UserRole::Staff->value, UserRole::Admin->value])],
        ], [
            'phone.regex' => 'Enter a 10-digit Nepali mobile number starting with 97 or 98.',
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
        ]);

        $user->forceFill([
            'role' => UserRole::from($data['role']),
            'is_active' => true,
            // The account has no password, so it can only be used after the person opens
            // the link sent to this address. That proves they own it.
            'email_verified_at' => now(),
        ])->save();

        $link = $this->sendInvitation($user);

        return redirect()->route('admin.users.index')
            ->with('success', "Account created for {$user->name}. A set-password link was emailed to {$user->email}.")
            ->with('dev_link', $link);
    }

    /** Send a fresh set-password link (e.g. the first one expired). */
    public function invite(User $user): RedirectResponse
    {
        if (! $user->isMunicipal()) {
            return back()->with('error', 'Invitations are only for staff and administrator accounts.');
        }

        $link = $this->sendInvitation($user);

        return back()
            ->with('success', "A new set-password link was emailed to {$user->email}.")
            ->with('dev_link', $link);
    }

    /**
     * Change role and active flag.
     * Citizens stay citizens; municipal accounts can switch between staff and admin.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot change your own role or deactivate yourself.');
        }

        $allowedRoles = $user->isCitizen()
            ? [UserRole::Citizen->value]
            : [UserRole::Staff->value, UserRole::Admin->value];

        $data = $request->validate([
            'role' => ['required', Rule::in($allowedRoles)],
            'is_active' => ['required', 'boolean'],
        ], [
            'role.in' => $user->isCitizen()
                ? 'Citizen accounts cannot become staff. Use "Add staff member" instead.'
                : 'Municipal accounts can only be Municipal staff or Administrator.',
        ]);

        $user->forceFill([
            'role' => UserRole::from($data['role']),
            'is_active' => (bool) $data['is_active'],
        ])->save();

        return back()->with('success', "{$user->name} updated.");
    }

    /** @return string|null the link itself on a developer laptop (emails only go to the log there) */
    private function sendInvitation(User $user): ?string
    {
        $token = Password::broker()->createToken($user);
        $user->notify(new StaffInvitation($token));

        return app()->environment('local') ? StaffInvitation::urlFor($user, $token) : null;
    }
}
