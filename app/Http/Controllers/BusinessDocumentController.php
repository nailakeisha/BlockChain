<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessDocumentController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $documentPath = $request->user()->nib_document;
        abort_unless(is_string($documentPath) && Storage::disk('local')->exists($documentPath), 404);

        return Storage::disk('local')->download(
            $documentPath,
            'nib-document.'.pathinfo($documentPath, PATHINFO_EXTENSION),
        );
    }
}
