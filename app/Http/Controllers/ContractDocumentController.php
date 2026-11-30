<?php

namespace App\Http\Controllers;

use App\Services\BlockchainDocumentStatus;
use App\Services\ContractActivationService;
use App\Services\ContractDocumentHash;
use App\Services\VendorApprovalStatus;
use App\Support\StatusPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ContractDocumentController extends Controller
{
    private function confirmedPayment(\App\Models\Contract $contract): ?object
    {
        $query = $contract->payments()->where('status', 'paid');

        if (Schema::hasColumn($contract->payments()->getModel()->getTable(), 'provider_status')) {
            $query->where('provider_status', 'settlement');
        }

        return $query->latest('payment_id')->first();
    }

    public function show(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        BlockchainDocumentStatus $blockchainStatus,
        VendorApprovalStatus $vendorApprovalStatus,
        ContractActivationService $activation,
    ): View {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);

        $record = $user->contracts()
            ->with(['client', 'vendor'])
            ->findOrFail($contract);
        $record = $activation->synchronize($record);
        $documentHash = $documentHasher->forContract($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);
        if ($documentHash !== null) {
            $blockchainRecord = $blockchainStatus->synchronize($blockchainRecord, $documentHash);
        }
        $blockchainTransactionMatches = $this->blockchainTransactionMatchesDocument($blockchainRecord, $documentHash);
        $payment = $this->confirmedPayment($record);
        $vendorDecision = $vendorApprovalStatus->resolve($record);
        $latestPaymentStatus = $record->payments()->latest('payment_id')->value('status');

        return view('contracts.document', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'preview' => $payment === null && ! in_array($record->status, ['paid', 'completed'], true),
            'canDownloadPdf' => $payment !== null || in_array($record->status, ['paid', 'completed'], true),
            'paymentStatus' => StatusPresenter::paymentLabel($latestPaymentStatus),
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
            'blockchainTransactionMatches' => $blockchainTransactionMatches,
            'blockchainPending' => $this->blockchainTransactionIsPending($blockchainRecord, $documentHash),
            'blockchainVerified' => $blockchainTransactionMatches
                && $this->blockchainRecordIsConfirmed($blockchainRecord)
                && $documentHash !== null,
            'blockchainMismatch' => $blockchainRecord !== null
                && $documentHash !== null
                && ! $this->blockchainRecordMatchesDigest($blockchainRecord, $documentHash),
            'vendorDecisionStatus' => $vendorDecision['status'],
            'approvalAt' => $vendorDecision['at'],
            'payment' => $payment,
        ]);
    }

    public function download(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        BlockchainDocumentStatus $blockchainStatus,
        VendorApprovalStatus $vendorApprovalStatus,
        ContractActivationService $activation,
    ) {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);
        $record = $user->contracts()->with(['client', 'vendor'])->findOrFail($contract);
        $record = $activation->synchronize($record);

        $payment = $this->confirmedPayment($record);
        abort_unless($payment !== null || in_array($record->status, ['paid', 'completed'], true),
            409,
            'Unduhan PDF tersedia setelah kontrak disetujui dan pembayaran dikonfirmasi.',
        );

        $documentHash = $documentHasher->freeze($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);
        $blockchainRecord = $blockchainStatus->synchronize($blockchainRecord, $documentHash);
        $blockchainTransactionMatches = $this->blockchainTransactionMatchesDocument($blockchainRecord, $documentHash);

        $vendorDecision = $vendorApprovalStatus->resolve($record);

        $pdf = app('dompdf.wrapper')->loadView('contracts.pdf', [
            'contract' => $record,
            'client' => $record->client,
            'vendor' => $record->vendor,
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
            'blockchainTransactionMatches' => $blockchainTransactionMatches,
            'blockchainPending' => $this->blockchainTransactionIsPending($blockchainRecord, $documentHash),
            'blockchainVerified' => $blockchainTransactionMatches && $this->blockchainRecordIsConfirmed($blockchainRecord),
            'payment' => $payment,
            'paymentStatus' => StatusPresenter::paymentLabel(
                $record->payments()->latest('payment_id')->value('status'),
            ),
            'vendorDecisionStatus' => $vendorDecision['status'],
            'approvalAt' => $vendorDecision['at'],
            'blockchainMismatch' => $blockchainRecord !== null
                && ! $this->blockchainRecordMatchesDigest($blockchainRecord, $documentHash),
        ]);

        return $pdf->download('Kontrak-'.$record->contract_code.'.pdf');
    }

    private function blockchainRecord(int $contractId): ?object
    {
        return Schema::hasTable(BlockchainDocumentStatus::TABLE)
            ? DB::table(BlockchainDocumentStatus::TABLE)->where('contract_id', $contractId)->orderByDesc('waktu')->first()
            : null;
    }

    private function blockchainTransactionMatchesDocument(?object $record, ?string $documentHash): bool
    {
        return $documentHash !== null
            && $this->blockchainRecordMatchesDigest($record, $documentHash)
            && is_string($record->tx_hash ?? null)
            && preg_match('/^0x[a-fA-F0-9]{64}$/', $record->tx_hash) === 1;
    }

    private function blockchainRecordMatchesDigest(?object $record, string $documentHash): bool
    {
        return $record !== null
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

    private function blockchainTransactionIsPending(?object $record, ?string $documentHash): bool
    {
        return $this->blockchainTransactionMatchesDocument($record, $documentHash)
            && in_array(
                strtolower(trim((string) ($record->status ?? ''))),
                ['submitted', 'pending', 'processing'],
                true,
            );
    }

}
