<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class VerificationController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('verification.index', [
            'user' => $user,
            'canSubmit' => $user->verification_status !== 'verified',
            'documentAvailable' => is_string($user->nib_document)
                && Storage::disk('local')->exists($user->nib_document),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->verification_status === 'verified', 409, 'A verified business cannot resubmit its verification documents.');

        $data = $request->validate([
            'nib_document' => [
                'required',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'extensions:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'verification_declaration' => ['accepted'],
        ]);

        $oldDocumentPath = $user->nib_document;
        $newDocumentPath = $data['nib_document']->store('nib-documents', 'local');
        if (! is_string($newDocumentPath)) {
            throw new RuntimeException('The NIB document could not be stored.');
        }

        try {
            $user->forceFill([
                'nib_document' => $newDocumentPath,
                'verification_status' => 'pending',
            ])->save();
        } catch (Throwable $exception) {
            if (! Storage::disk('local')->delete($newDocumentPath)) {
                Log::error('Unable to remove the submitted NIB document after verification submission failed.', [
                    'path' => $newDocumentPath,
                ]);
            }

            throw $exception;
        }

        if (
            is_string($oldDocumentPath)
            && $oldDocumentPath !== $newDocumentPath
            && ! Storage::disk('local')->delete($oldDocumentPath)
        ) {
            Log::warning('Unable to remove the previous NIB document after verification submission.', [
                'path' => $oldDocumentPath,
                'user_id' => $user->user_id,
            ]);
        }

        return back()->with('success', 'Dokumen berhasil dikirim dan status verifikasi tetap menunggu pemeriksaan.');
    }
}
