<?php

namespace App\Services;

use App\Models\Contract;
use JsonException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ContractDocumentHash
{
    public function forContract(Contract $contract): ?string
    {
        $storedHash = $contract->getAttribute('document_hash');
        if (is_string($storedHash) && preg_match('/^[a-f0-9]{64}$/i', $storedHash) === 1) {
            return strtolower($storedHash);
        }

        if ($contract->payments()->where('status', 'paid')->exists()
            || in_array($contract->status, ['paid', 'completed'], true)) {
            return $this->freeze($contract);
        }

        return null;
    }

    public function freeze(Contract $contract): string
    {
        $storedHash = $contract->getAttribute('document_hash');
        if (is_string($storedHash) && preg_match('/^[a-f0-9]{64}$/i', $storedHash) === 1) {
            return strtolower($storedHash);
        }

        if (! Schema::hasColumn($contract->getTable(), 'document_hash')) {
            throw new RuntimeException('Run the database migrations before freezing a contract digest.');
        }

        return DB::transaction(function () use ($contract): string {
            $lockedContract = Contract::query()
                ->lockForUpdate()
                ->findOrFail($contract->getKey());
            $storedHash = $lockedContract->getAttribute('document_hash');
            if (is_string($storedHash) && preg_match('/^[a-f0-9]{64}$/i', $storedHash) === 1) {
                return strtolower($storedHash);
            }

            $existingBlockchainHash = $this->existingBlockchainHash($lockedContract);
            if ($existingBlockchainHash !== null) {
                $attributes = ['document_hash' => $existingBlockchainHash];
                $lockedContract->forceFill($attributes)->save();
                $contract->forceFill($attributes);

                return $existingBlockchainHash;
            }

            $snapshot = $this->canonicalSnapshot($lockedContract);
            $encodedSnapshot = json_encode(
                $snapshot,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
            $documentHash = hash('sha256', $encodedSnapshot);
            $attributes = ['document_hash' => $documentHash];
            if (Schema::hasColumn($lockedContract->getTable(), 'document_snapshot')) {
                $attributes['document_snapshot'] = $snapshot;
            }

            $lockedContract->forceFill($attributes)->save();
            $contract->forceFill($attributes);

            return $documentHash;
        });
    }

    private function existingBlockchainHash(Contract $contract): ?string
    {
        if (! Schema::hasTable('sepolia_document_records')
            || ! Schema::hasColumn('sepolia_document_records', 'doc_hash')
            || ! Schema::hasColumn('sepolia_document_records', 'tx_hash')) {
            return null;
        }

        $query = DB::table('sepolia_document_records')
            ->where('contract_id', $contract->getKey())
            ->whereNotNull('tx_hash')
            ->whereNotNull('doc_hash');
        if (Schema::hasColumn('sepolia_document_records', 'waktu')) {
            $query->orderByDesc('waktu');
        }

        $hash = $query->value('doc_hash');
        if (! is_string($hash)) {
            return null;
        }

        $hash = strtolower(preg_replace('/^0x/i', '', trim($hash)) ?? '');

        return preg_match('/^[a-f0-9]{64}$/', $hash) === 1 ? $hash : null;
    }

    /**
     * @throws JsonException
     */
    public function canonicalSnapshot(Contract $contract): array
    {
        $snapshot = [
            'client_id' => (int) $contract->client_id,
            'contract_code' => $contract->contract_code,
            'contract_name' => $contract->contract_name,
            'contract_template' => $contract->contract_template,
            'description' => $contract->description,
            'delivery_address' => $contract->delivery_address,
            'delivery_notes' => $contract->delivery_notes,
            'delivery_time' => $contract->delivery_time,
            'end_date' => $contract->end_date?->format('Y-m-d'),
            'items' => $contract->items,
            'jadwal_kirim' => $contract->jadwal_kirim?->format('Y-m-d'),
            'payment_due_date' => $contract->payment_due_date?->format('Y-m-d'),
            'payment_scheme' => $contract->payment_scheme,
            'penalty_clause' => $contract->penalty_clause,
            'start_date' => $contract->start_date?->format('Y-m-d'),
            'syarat_bayar' => $contract->syarat_bayar,
            'total_harga' => (string) $contract->getRawOriginal('total_harga'),
            'vendor_id' => (int) $contract->vendor_id,
        ];

        return $this->sortRecursively($snapshot);
    }

    public function changedFields(Contract $contract, mixed $frozenSnapshot): array
    {
        if (is_string($frozenSnapshot)) {
            try {
                $frozenSnapshot = json_decode($frozenSnapshot, true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return [];
            }
        }
        if (! is_array($frozenSnapshot)) {
            return [];
        }

        $currentSnapshot = $this->canonicalSnapshot($contract);
        $keys = array_unique([...array_keys($frozenSnapshot), ...array_keys($currentSnapshot)]);
        $changed = [];
        foreach ($keys as $key) {
            $frozenValue = json_encode($frozenSnapshot[$key] ?? null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $currentValue = json_encode($currentSnapshot[$key] ?? null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($frozenValue !== $currentValue) {
                $changed[] = $key;
            }
        }

        return $changed;
    }

    private function sortRecursively(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = $this->sortRecursively($item);
            }
        }

        return $value;
    }
}
