<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class BusinessProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('business.profile', [
            'user' => $user,
            'documentAvailable' => is_string($user->nib_document)
                && Storage::disk('local')->exists($user->nib_document),
        ]);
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
            'nib' => [
                'required',
                'digits:13',
                Rule::unique('users', 'nib')->ignore($user->user_id, 'user_id'),
            ],
            'business_address' => ['required', 'string', 'max:2000'],
            'nib_document' => [
                'nullable',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'extensions:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);
        $verifiedProfileChanged = $user->verification_status === 'verified'
            && (
                $user->business_name !== $data['business_name']
                || $user->business_category !== $data['business_category']
                || trim((string) $user->nib) !== $data['nib']
                || $user->business_address !== $data['business_address']
                || isset($data['nib_document'])
            );
        if ($verifiedProfileChanged) {
            $data['verification_status'] = 'pending';
        }

        $oldDocumentPath = $user->nib_document;
        $newDocumentPath = null;
        if (isset($data['nib_document'])) {
            $newDocumentPath = $data['nib_document']->store('nib-documents', 'local');
            if (! is_string($newDocumentPath)) {
                throw new RuntimeException('The NIB document could not be stored.');
            }
            $data['nib_document'] = $newDocumentPath;
        }

        try {
            $user->fill($data)->save();
        } catch (Throwable $exception) {
            if (is_string($newDocumentPath) && ! Storage::disk('local')->delete($newDocumentPath)) {
                Log::error('Unable to remove the replacement NIB document after the business profile update failed.', [
                    'path' => $newDocumentPath,
                ]);
            }

            throw $exception;
        }

        if (
            is_string($newDocumentPath)
            && is_string($oldDocumentPath)
            && $newDocumentPath !== $oldDocumentPath
            && ! Storage::disk('local')->delete($oldDocumentPath)
        ) {
            Log::warning('Unable to remove the old NIB document after the business profile was updated.', [
                'path' => $oldDocumentPath,
                'user_id' => $user->user_id,
            ]);
        }

        $message = $verifiedProfileChanged
            ? 'Profil diperbarui. Perubahan data legal memerlukan verifikasi ulang.'
            : 'Profil bisnis berhasil diperbarui.';

        return redirect()->route('business.profile')->with('success', $message);
    }
}
