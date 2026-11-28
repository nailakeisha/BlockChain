<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
            'role' => ['required', 'in:client,vendor,admin'],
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
            'nib' => ['required', 'digits:13', 'unique:users,nib'],
            'nib_document' => [
                'required',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'extensions:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'business_address' => ['required', 'string', 'max:2000'],
        ]);

        $document = $data['nib_document'];
        unset($data['password_confirmation']);
        $documentPath = null;

        try {
            $documentPath = $document->store('nib-documents', 'local');
            if (! is_string($documentPath)) {
                throw new RuntimeException('The NIB document could not be stored.');
            }

            $user = User::create([
                'user_name' => $data['user_name'],
                'user_email' => $data['user_email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'business_name' => $data['business_name'],
                'nib' => $data['nib'],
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

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc'],
        ]);
        $status = Password::sendResetLink(['user_email' => $data['email']]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['required', 'same:password'],
        ]);
        $credentials = [
            'user_email' => $data['email'],
            'token' => $data['token'],
            'password' => $data['password'],
            'password_confirmation' => $data['password_confirmation'],
        ];
        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
            ])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
