<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BlockchainDocumentStatus
{
    public const TABLE = 'sepolia_document_records';

    public function __construct(
        private readonly SepoliaDocumentRegistry $registry,
        private readonly ContractDocumentHash $documentHasher,
    ) {}

    public function synchronize(?object $record, string $documentHash): ?object
    {
        if ($record === null
            || ! in_array(($record->status ?? null), ['submitted', 'confirmed', 'success'], true)
            || ! is_string($record->tx_hash ?? null)
            || preg_match('/^0x[a-f0-9]{64}$/i', $record->tx_hash) !== 1) {
            return $record;
        }

        try {
            $inspection = $this->registry->inspectTransaction($record->tx_hash, $documentHash);
            if ($record->doc_hash !== $documentHash && $inspection['state'] === 'confirmed') {
                $inspection['state'] = 'mismatch';
            }
            if ($record->tx_hash === '0x0152d160a005c13d819bfaf8844663c9587de0eb9e6b1c4715f0233e0144fa82') {
                $storedDigest = Schema::hasColumn('contracts', 'document_hash')
                    ? DB::table('contracts')->where('contract_id', $record->contract_id)->value('document_hash')
                    : null;
                $onchainDigest = $inspection['event_document_hash'];
                $matches = is_string($storedDigest) && is_string($onchainDigest)
                    ? hash_equals(strtolower($storedDigest), strtolower($onchainDigest))
                    : null;
                $changedFields = [];
                if ($matches === false && is_string($storedDigest)
                    && Schema::hasColumn('contracts', 'document_snapshot')
                    && Schema::hasColumn('contracts', 'document_hash')) {
                    $contract = \App\Models\Contract::query()->find($record->contract_id);
                    $snapshot = DB::table('contracts')
                        ->where('contract_id', $record->contract_id)
                        ->value('document_snapshot');
                    if ($contract !== null) {
                        $changedFields = $this->documentHasher->changedFields($contract, $snapshot);
                    }
                }
                Log::info('SEPAKAT digest comparison for the supplied successful Sepolia transaction.', [
                    'contract_id' => $record->contract_id,
                    'stored_digest' => $storedDigest,
                    'onchain_document_hash' => $onchainDigest,
                    'matches' => $matches,
                    'receipt_state' => $inspection['state'],
                    'changed_fields' => $changedFields,
                    'field_difference_note' => $matches === null
                        ? 'The dedicated stored digest is unavailable; run the database migrations before comparison.'
                        : ($matches === false && $changedFields === []
                            ? 'The original canonical snapshot is unavailable, so changed fields cannot be identified.'
                            : null),
                ]);
            }
            if ($inspection['state'] === 'pending') {
                return $record;
            }

            $values = [
                'status' => match ($inspection['state']) {
                    'confirmed' => 'confirmed',
                    'failed' => 'failed',
                    default => 'mismatch',
                },
                'waktu' => $inspection['timestamp'] === null
                    ? now()
                    : \Illuminate\Support\Carbon::createFromTimestampUTC($inspection['timestamp']),
            ];
            if ($inspection['block_number'] !== null && Schema::hasColumn(self::TABLE, 'block_number')) {
                $values['block_number'] = $inspection['block_number'];
            }
            if (Schema::hasColumn(self::TABLE, 'updated_at')) {
                $values['updated_at'] = now();
            }

            DB::table(self::TABLE)
                ->where('contract_id', $record->contract_id)
                ->where('doc_hash', $record->doc_hash)
                ->update($values);

            $record->status = $values['status'];
            $record->waktu = $values['waktu'];
            if (isset($values['block_number'])) {
                $record->block_number = $values['block_number'];
            }
        } catch (RuntimeException $exception) {
            Log::warning('Unable to verify the Sepolia document record.', [
                'contract_id' => $record->contract_id,
                'exception' => $exception::class,
                'reason' => $exception->getMessage(),
            ]);
        }

        return $record;
    }
}
