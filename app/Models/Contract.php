<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    protected $primaryKey = 'contract_id';

    public const STATUSES = [
        'draft',
        'pending_review',
        'revision',
        'approved',
        'rejected',
        'awaiting_payment',
        'paid',
        'active',
        'completed',
        'cancelled',
    ];

    protected $fillable = [
        'client_id',
        'vendor_id',
        'contract_code',
        'contract_name',
        'total_harga',
        'jadwal_kirim',
        'syarat_bayar',
        'status',
        'versi',
        'waktu_acc',
        'contract_template',
        'items',
        'delivery_time',
        'delivery_address',
        'delivery_notes',
        'payment_scheme',
        'payment_due_date',
        'penalty_clause',
        'start_date',
        'end_date',
        'description',
        'document_hash',
        'document_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'total_harga' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'jadwal_kirim' => 'date',
            'payment_due_date' => 'date',
            'waktu_acc' => 'datetime',
            'items' => 'array',
            'document_snapshot' => 'array',
        ];
    }

    public static function filterStatuses(): array
    {
        return array_merge(self::STATUSES, ['scheduled']);
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === 'approved'
            && $this->start_date !== null
            && $this->start_date->toDateString() > Carbon::now('Asia/Jakarta')->toDateString()) {
            return 'scheduled';
        }

        return $this->status;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id', 'user_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id', 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'contract_id', 'contract_id');
    }
}
