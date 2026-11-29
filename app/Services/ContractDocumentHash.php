<?php

namespace App\Services;

use App\Models\Contract;
use JsonException;

class ContractDocumentHash
{
    /**
     * @throws JsonException
     */
    public function forContract(Contract $contract): string
    {
        return hash('sha256', json_encode(
            [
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
            ],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ));
    }
}
