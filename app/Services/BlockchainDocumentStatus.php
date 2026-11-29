<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BlockchainDocumentStatus
{
    public const TABLE = 'sepolia_document_records';

    public function __construct(private readonly SepoliaDocumentRegistry $registry) {}

    public function synchronize(?object $record, string $documentHash): ?object
    {
        if ($record === null
            || ($record->status ?? null) !== 'submitted'
            || ! is_string($record->doc_hash ?? null)
            || ! hash_equals(strtolower($documentHash), strtolower(preg_replace('/^0x/i', '', $record->doc_hash)))
            || ! is_string($record->tx_hash ?? null)
            || preg_match('/^0x[a-f0-9]{64}$/i', $record->tx_hash) !== 1) {
            return $record;
        }

        try {
            if (! $this->registry->verifyDocument($documentHash)) {
                return $record;
            }

            $values = [
                'status' => 'confirmed',
                'waktu' => now(),
            ];
            if (Schema::hasColumn(self::TABLE, 'updated_at')) {
                $values['updated_at'] = now();
            }

            DB::table(self::TABLE)
                ->where('contract_id', $record->contract_id)
                ->where('doc_hash', $record->doc_hash)
                ->update($values);

            $record->status = 'confirmed';
            $record->waktu = now();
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
