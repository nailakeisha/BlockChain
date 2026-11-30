<?php

namespace App\Services;

use App\Models\Contract;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VendorApprovalStatus
{
    public function hasEverBeenApproved(Contract $contract): bool
    {
        if (Schema::hasTable('contract_status_logs')) {
            $statusColumn = Schema::hasColumn('contract_status_logs', 'to_status')
                ? 'to_status'
                : (Schema::hasColumn('contract_status_logs', 'status') ? 'status' : null);

            if ($statusColumn !== null
                && DB::table('contract_status_logs')
                    ->where('contract_id', $contract->contract_id)
                    ->where($statusColumn, 'approved')
                    ->exists()) {
                return true;
            }
        }

        if (Schema::hasTable('contract_logs')
            && Schema::hasColumn('contract_logs', 'status_sesudah')
            && DB::table('contract_logs')
                ->where('contract_id', $contract->contract_id)
                ->where('status_sesudah', 'approved')
                ->exists()) {
            return true;
        }

        if (Schema::hasColumn($contract->getTable(), 'waktu_acc')
            && $contract->waktu_acc !== null) {
            return true;
        }

        return in_array($contract->status, ['approved', 'awaiting_payment', 'active', 'completed'], true);
    }

    /**
     * @return array{status: 'pending'|'approved'|'rejected'|'revision', at: ?Carbon}
     */
    public function resolve(Contract $contract): array
    {
        if (Schema::hasTable('contract_status_logs')) {
            $query = DB::table('contract_status_logs')
                ->where('contract_id', $contract->contract_id);

            $statusColumn = Schema::hasColumn('contract_status_logs', 'to_status')
                ? 'to_status'
                : (Schema::hasColumn('contract_status_logs', 'status') ? 'status' : null);

            if ($statusColumn !== null) {
                $latest = (clone $query)
                    ->whereIn($statusColumn, ['approved', 'rejected', 'revision'])
                    ->orderByDesc('created_at')
                    ->first();

                if ($latest !== null) {
                    $status = (string) ($latest->{$statusColumn});
                    if (in_array($status, ['approved', 'rejected', 'revision'], true)) {
                        return [
                            'status' => $status,
                            'at' => $status === 'approved'
                                ? ($this->approvalTime($contract) ?? $this->parseTime($latest->created_at ?? null))
                                : $this->parseTime($latest->created_at ?? null),
                        ];
                    }
                }
            }
        }

        if (Schema::hasTable('contract_logs')) {
            if (! Schema::hasColumn('contract_logs', 'status_sesudah')
                || ! Schema::hasColumn('contract_logs', 'created_at')) {
                // Legacy table exists in a different shape; no decision can be inferred safely.
            } else {
            $latestLegacy = DB::table('contract_logs')
                ->where('contract_id', $contract->contract_id)
                ->whereIn('status_sesudah', ['approved', 'rejected', 'revision'])
                ->orderByDesc('created_at')
                ->first();

            if ($latestLegacy !== null) {
                $status = (string) $latestLegacy->status_sesudah;
                if (in_array($status, ['approved', 'rejected', 'revision'], true)) {
                    return [
                        'status' => $status,
                        'at' => $status === 'approved'
                            ? ($this->approvalTime($contract) ?? $this->parseTime($latestLegacy->created_at ?? null))
                            : $this->parseTime($latestLegacy->created_at ?? null),
                    ];
                }
            }
            }
        }

        if ($contract->status === 'rejected') {
            return ['status' => 'rejected', 'at' => null];
        }
        if (in_array($contract->status, ['approved', 'awaiting_payment', 'active', 'completed'], true)) {
            return [
                'status' => 'approved',
                'at' => $this->approvalTime($contract),
            ];
        }
        if ($contract->status === 'paid' && Schema::hasColumn($contract->getTable(), 'waktu_acc')
            && $contract->waktu_acc !== null) {
            return [
                'status' => 'approved',
                'at' => $this->parseTime($contract->waktu_acc),
            ];
        }

        return ['status' => 'pending', 'at' => null];
    }

    private function approvalTime(Contract $contract): ?Carbon
    {
        return Schema::hasColumn($contract->getTable(), 'waktu_acc')
            ? $this->parseTime($contract->waktu_acc)
            : null;
    }

    private function parseTime(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, 'Asia/Jakarta')->timezone('Asia/Jakarta');
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
