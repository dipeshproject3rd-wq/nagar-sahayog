<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompleteProfileController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (filled($request->user()->phone)) {
            return redirect()->route('dashboard');
        }

        return view('auth.complete-profile');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => preg_replace('/\D+/', '', (string) $request->input('phone'))]);

        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(97|98)\d{8}$/'],
        ], [
            'phone.regex' => 'Enter a 10-digit Nepali mobile number starting with 97 or 98.',
        ]);

        $request->user()->forceFill(['phone' => $data['phone']])->save();

        return redirect()->route('dashboard')->with('success', 'Thank you. Your profile is complete.');
    }
}
