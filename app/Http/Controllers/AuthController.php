<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'user_email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['required', 'in:client,vendor'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'user_email' => 'The email or password is incorrect.',
            ]);
        }

        $request->session()->regenerate();

        if (Auth::user()?->role === 'vendor') {
            return redirect()->route('vendor.dashboard');
        }

        return redirect()->route('dashboard');
    }

    public function showRegistration(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_name' => ['required', 'string', 'max:100'],
            'user_email' => ['required', 'email:rfc', 'max:255', 'unique:users,user_email'],
            'password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['required', 'same:password'],
            'role' => ['required', 'in:client,vendor'],
            'business_name' => ['required', 'string', 'max:150'],
            'business_category' => ['required', 'string', 'max:100'],
            'nib' => [
                Rule::requiredIf($request->input('role') === 'vendor'),
                'nullable',
                'digits:13',
                'unique:users,nib',
            ],
            'nib_document' => [
                Rule::requiredIf($request->input('role') === 'vendor'),
                'nullable',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'extensions:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'business_address' => ['required', 'string', 'max:2000'],
        ]);

        $document = $data['role'] === 'vendor' ? ($data['nib_document'] ?? null) : null;
        unset($data['password_confirmation']);
        $documentPath = null;

        try {
            if ($document instanceof \Illuminate\Http\UploadedFile) {
                $documentPath = $document->store('nib-documents', 'local');
                if (! is_string($documentPath)) {
                    throw new RuntimeException('Dokumen NIB tidak dapat disimpan.');
                }
            }

            $user = User::create([
                'user_name' => $data['user_name'],
                'user_email' => $data['user_email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'business_name' => $data['business_name'],
                'nib' => $data['role'] === 'vendor' ? ($data['nib'] ?? null) : null,
                'nib_document' => $documentPath,
                'business_address' => $data['business_address'],
                'business_category' => $data['business_category'],
                'verification_status' => 'pending',
            ]);
        } catch (Throwable $exception) {
            if (is_string($documentPath) && ! Storage::disk('local')->delete($documentPath)) {
                Log::error('Unable to remove the NIB document after registration failed.', [
                    'path' => $documentPath,
                ]);
            }

            throw $exception;
        }

        return redirect()->route('login')->with('status', 'Account created successfully. Please sign in.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
