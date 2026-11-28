<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        if ($request->user()->role === 'vendor') {
            return view('vendor.settings', ['vendor' => $request->user()]);
        }

        return view('profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'user_name' => ['required', 'string', 'max:100'],
            'user_email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'user_email')->ignore($user->user_id, 'user_id'),
            ],
        ]);

        $user->fill($data)->save();

        return redirect()->route('profile.show')->with('success', 'Profil pengguna berhasil diperbarui.');
    }
}
