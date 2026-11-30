<?php

namespace App\Services;

use App\Models\Contract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;

class ContractActivationService
{
    private const APPROVED_STATUSES = ['approved', 'awaiting_payment', 'paid'];

    public function statusAfterApproval(Contract $contract): string
    {
        if ($contract->start_date === null) {
            return 'approved';
        }

        return $this->startDateHasArrived($contract) ? 'active' : 'approved';
    }

    public function recordVendorDecision(
        Contract $contract,
        string $decision,
        int $vendorId,
        ?string $note = null,
        bool $recordLegacyLog = false,
    ): void {
        DB::transaction(function () use ($contract, $decision, $vendorId, $note, $recordLegacyLog): void {
            $record = Contract::query()
                ->whereKey($contract->contract_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(in_array($record->status, ['draft', 'pending_review', 'revision'], true), 409, 'Contract cannot be reviewed in its current status.');

            $previousStatus = $record->status;
            $nextStatus = $decision === 'approved'
                ? $this->statusAfterApproval($record)
                : $decision;
            $values = ['status' => $nextStatus];

            if ($decision === 'approved' && Schema::hasColumn($record->getTable(), 'waktu_acc')) {
                $values['waktu_acc'] = now();
            }

            $record->update($values);
            $this->recordStatusTransition($record->contract_id, $previousStatus, $decision, $vendorId);

            if ($nextStatus !== $decision) {
                $this->recordStatusTransition($record->contract_id, $decision, $nextStatus, null);
            }

            if ($recordLegacyLog && Schema::hasTable('contract_logs')) {
                DB::table('contract_logs')->insert([
                    'contract_id' => $record->contract_id,
                    'user_id' => $vendorId,
                    'aksi' => 'vendor_status_review',
                    'status_sebelum' => $previousStatus,
                    'status_sesudah' => $decision,
                    'keterangan' => $note ?: null,
                    'tx_hash' => null,
                    'created_at' => now(),
                ]);
            }
        });
    }

    public function synchronize(Contract $contract): Contract
    {
        $synchronized = DB::transaction(function () use ($contract): Contract {
            $record = Contract::query()
                ->whereKey($contract->contract_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($record->status, self::APPROVED_STATUSES, true)
                || ($record->status === 'paid' && ! $this->hasVendorApproval($record))) {
                return $record;
            }

            $nextStatus = $this->statusAfterApproval($record);
            if ($nextStatus === $record->status) {
                return $record;
            }

            $previousStatus = $record->status;
            $record->update(['status' => $nextStatus]);
            $this->recordStatusTransition($record->contract_id, $previousStatus, $nextStatus, null);

            return $record;
        });

        $contract->setRawAttributes($synchronized->getAttributes(), true);

        return $contract;
    }

    public function synchronizeAll(): int
    {
        return DB::transaction(function (): int {
            $updated = 0;

            Contract::query()
                ->whereIn('status', self::APPROVED_STATUSES)
                ->whereNotNull('start_date')
                ->whereDate('start_date', '<=', Carbon::now('Asia/Jakarta')->toDateString())
                ->orderBy('contract_id')
                ->chunkById(100, function ($contracts) use (&$updated): void {
                    foreach ($contracts as $contract) {
                        $before = $contract->status;
                        $after = $this->synchronize($contract);
                        if ($before !== $after->status) {
                            $updated++;
                        }
                    }
                }, 'contract_id');

            return $updated;
        });
    }

    public function synchronizeAllForRequest(): void
    {
        try {
            $this->synchronizeAll();
        } catch (QueryException $exception) {
            Log::error('Contract activation synchronization failed during a web request.', [
                'exception' => $exception::class,
            ]);
        }
    }

    private function startDateHasArrived(Contract $contract): bool
    {
        return $contract->start_date->toDateString()
            <= Carbon::now('Asia/Jakarta')->toDateString();
    }

    private function hasVendorApproval(Contract $contract): bool
    {
        if (Schema::hasTable('contract_status_logs')) {
            $statusColumn = Schema::hasColumn('contract_status_logs', 'to_status')
                ? 'to_status'
                : (Schema::hasColumn('contract_status_logs', 'status') ? 'status' : null);

            if ($statusColumn !== null && Schema::hasColumn('contract_status_logs', 'created_at')) {
                $latestDecision = DB::table('contract_status_logs')
                    ->where('contract_id', $contract->contract_id)
                    ->whereIn($statusColumn, ['approved', 'rejected', 'revision'])
                    ->orderByDesc('created_at')
                    ->first();

                if ($latestDecision !== null) {
                    return $latestDecision->{$statusColumn} === 'approved';
                }
            }
        }

        if (Schema::hasTable('contract_logs')
            && Schema::hasColumn('contract_logs', 'status_sesudah')
            && Schema::hasColumn('contract_logs', 'created_at')) {
            $latestDecision = DB::table('contract_logs')
                ->where('contract_id', $contract->contract_id)
                ->whereIn('status_sesudah', ['approved', 'rejected', 'revision'])
                ->orderByDesc('created_at')
                ->first();

            if ($latestDecision !== null) {
                return $latestDecision->status_sesudah === 'approved';
            }
        }

        return Schema::hasColumn($contract->getTable(), 'waktu_acc')
            && $contract->waktu_acc !== null;
    }

    private function recordStatusTransition(int $contractId, string $from, string $to, ?int $userId): void
    {
        if (! Schema::hasTable('contract_status_logs')) {
            return;
        }

        $log = ['contract_id' => $contractId];
        foreach ([
            [['from_status', 'previous_status'], $from],
            [['to_status', 'status'], $to],
            [['changed_by', 'user_id'], $userId],
            [['created_at'], now()],
        ] as [$columns, $value]) {
            foreach ($columns as $column) {
                if (Schema::hasColumn('contract_status_logs', $column)) {
                    $log[$column] = $value;
                    break;
                }
            }
        }

        DB::table('contract_status_logs')->insert($log);
    }
}
