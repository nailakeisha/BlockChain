<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('business.profile', ['user' => $user]);
    }

    public function edit(Request $request): View
    {
        return view('business.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_category' => ['required', 'string', 'max:100'],
            'business_address' => ['required', 'string', 'max:2000'],
        ]);
        $user->fill($data)->save();

        return redirect()->route('business.profile')->with('success', 'Profil bisnis berhasil diperbarui.');
    }
}
