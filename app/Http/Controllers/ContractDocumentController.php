<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class ContractDocumentController extends Controller
{
    public function show(Request $request, int $contract): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);

        $record = $user->contracts()
            ->with(['client', 'vendor'])
            ->findOrFail($contract);
        $documentHash = $this->documentHash($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);

        return view('contracts.document', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'preview' => $record->status !== 'paid' && $record->status !== 'completed',
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
            'blockchainVerified' => $this->blockchainMatchesDocument($blockchainRecord, $documentHash),
            'payment' => $record->payments()->where('status', 'paid')->latest('payment_id')->first(),
        ]);
    }

    public function download(Request $request, int $contract)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);
        $record = $user->contracts()->with(['client', 'vendor'])->findOrFail($contract);
        $documentHash = $this->documentHash($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);

        abort_unless(in_array($record->status, ['paid', 'completed'], true),
            409,
            'Unduhan PDF tersedia setelah kontrak disetujui dan pembayaran dikonfirmasi.',
        );

        $pdf = app('dompdf.wrapper')->loadView('contracts.pdf', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
            'blockchainVerified' => $this->blockchainMatchesDocument($blockchainRecord, $documentHash),
            'payment' => $record->payments()->where('status', 'paid')->latest('payment_id')->first(),
        ]);

        return $pdf->download('Kontrak-'.$record->contract_code.'.pdf');
    }

    private function documentHash($contract): string
    {
        return hash('sha256', json_encode(
            $this->canonicalDocumentData($contract),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ));
    }

    private function blockchainRecord(int $contractId): ?object
    {
        return Schema::hasTable('blockchain_records')
            ? DB::table('blockchain_records')->where('contract_id', $contractId)->orderByDesc('waktu')->first()
            : null;
    }

    private function blockchainMatchesDocument(?object $record, string $documentHash): bool
    {
        $status = strtolower(trim((string) ($record->status ?? '')));

        return $record !== null
            && is_string($record->tx_hash ?? null)
            && preg_match('/^0x[a-fA-F0-9]{64}$/', $record->tx_hash) === 1
            && in_array($status, ['confirmed', 'success', 'successful', 'completed', 'mined'], true)
            && is_string($record->doc_hash ?? null)
            && hash_equals(strtolower($documentHash), strtolower(preg_replace('/^0x/i', '', $record->doc_hash)));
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
