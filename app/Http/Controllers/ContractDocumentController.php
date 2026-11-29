<?php

namespace App\Http\Controllers;

use App\Services\BlockchainDocumentStatus;
use App\Services\ContractDocumentHash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ContractDocumentController extends Controller
{
    public function show(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        BlockchainDocumentStatus $blockchainStatus,
    ): View {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);

        $record = $user->contracts()
            ->with(['client', 'vendor'])
            ->findOrFail($contract);
        $documentHash = $documentHasher->forContract($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);
        $blockchainRecord = $blockchainStatus->synchronize($blockchainRecord, $documentHash);
        $blockchainTransactionMatches = $this->blockchainTransactionMatchesDocument($blockchainRecord, $documentHash);

        return view('contracts.document', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'preview' => $record->status !== 'paid' && $record->status !== 'completed',
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
            'blockchainTransactionMatches' => $blockchainTransactionMatches,
            'blockchainVerified' => $blockchainTransactionMatches && $this->blockchainRecordIsConfirmed($blockchainRecord),
            'payment' => $record->payments()->where('status', 'paid')->latest('payment_id')->first(),
        ]);
    }

    public function download(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        BlockchainDocumentStatus $blockchainStatus,
    ) {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);
        $record = $user->contracts()->with(['client', 'vendor'])->findOrFail($contract);
        $documentHash = $documentHasher->forContract($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);
        $blockchainRecord = $blockchainStatus->synchronize($blockchainRecord, $documentHash);
        $blockchainTransactionMatches = $this->blockchainTransactionMatchesDocument($blockchainRecord, $documentHash);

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
            'blockchainTransactionMatches' => $blockchainTransactionMatches,
            'blockchainVerified' => $blockchainTransactionMatches && $this->blockchainRecordIsConfirmed($blockchainRecord),
            'payment' => $record->payments()->where('status', 'paid')->latest('payment_id')->first(),
        ]);

        return $pdf->download('Kontrak-'.$record->contract_code.'.pdf');
    }

    private function blockchainRecord(int $contractId): ?object
    {
        return Schema::hasTable(BlockchainDocumentStatus::TABLE)
            ? DB::table(BlockchainDocumentStatus::TABLE)->where('contract_id', $contractId)->orderByDesc('waktu')->first()
            : null;
    }

    private function blockchainTransactionMatchesDocument(?object $record, string $documentHash): bool
    {
        return $record !== null
            && is_string($record->tx_hash ?? null)
            && preg_match('/^0x[a-fA-F0-9]{64}$/', $record->tx_hash) === 1
            && is_string($record->doc_hash ?? null)
            && hash_equals(strtolower($documentHash), strtolower(preg_replace('/^0x/i', '', $record->doc_hash)));
    }

    private function blockchainRecordIsConfirmed(?object $record): bool
    {
        return in_array(
            strtolower(trim((string) ($record->status ?? ''))),
            ['confirmed', 'success', 'successful', 'completed', 'mined'],
            true,
        );
    }
}
