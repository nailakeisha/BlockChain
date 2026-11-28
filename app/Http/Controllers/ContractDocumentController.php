<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class ContractDocumentController extends Controller
{
    public function show(Request $request, int $contract): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);

        $record = $user->contracts()
            ->with(['client', 'vendor'])
            ->findOrFail($contract);

        return view('contracts.document', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'preview' => $record->status !== 'paid' && $record->status !== 'completed',
            'documentHash' => hash('sha256', json_encode($this->canonicalDocumentData($record), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
            'blockchainRecord' => Schema::hasTable('blockchain_records')
                ? \Illuminate\Support\Facades\DB::table('blockchain_records')->where('contract_id', $record->contract_id)->orderByDesc('waktu')->first()
                : null,
        ]);
    }

    public function download(Request $request, int $contract)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);
        $record = $user->contracts()->with(['client', 'vendor'])->findOrFail($contract);

        abort_unless(in_array($record->status, ['paid', 'completed', 'active'], true),
            409,
            'Unduhan PDF tersedia setelah kontrak disetujui dan pembayaran dikonfirmasi.',
        );

        $pdf = app('dompdf.wrapper')->loadView('contracts.pdf', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'documentHash' => hash('sha256', json_encode($this->canonicalDocumentData($record), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        ]);

        return $pdf->download('Kontrak-'.$record->contract_code.'.pdf');
    }

    private function canonicalDocumentData($contract): array
    {
        return [
            'contract_code' => $contract->contract_code,
            'contract_name' => $contract->contract_name,
            'contract_template' => $contract->contract_template,
            'client_id' => $contract->client_id,
            'vendor_id' => $contract->vendor_id,
            'total_harga' => (string) $contract->getRawOriginal('total_harga'),
            'start_date' => $contract->start_date?->format('Y-m-d'),
            'end_date' => $contract->end_date?->format('Y-m-d'),
            'jadwal_kirim' => $contract->jadwal_kirim?->format('Y-m-d'),
            'items' => $contract->items,
            'delivery_time' => $contract->delivery_time,
            'delivery_address' => $contract->delivery_address,
            'delivery_notes' => $contract->delivery_notes,
            'payment_scheme' => $contract->payment_scheme,
            'payment_due_date' => $contract->payment_due_date?->format('Y-m-d'),
            'syarat_bayar' => $contract->syarat_bayar,
            'penalty_clause' => $contract->penalty_clause,
            'description' => $contract->description,
        ];
    }
}
