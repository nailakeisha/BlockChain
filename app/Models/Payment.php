<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Payment extends Model
{
    protected $primaryKey = 'payment_id';

    protected $fillable = [
        'contract_id',
        'provider',
        'order_id',
        'transaction_id',
        'gateway_transaction_id',
        'amount',
        'jumlah',
        'status',
        'provider_status',
        'payment_type',
        'metode_bayar',
        'snap_token',
        'redirect_url',
        'payment_url',
        'expired_at',
        'paid_at',
    ];

    protected $hidden = [
        'snap_token',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'jumlah' => 'decimal:2',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function getAmountAttribute(): mixed
    {
        return $this->attributes['amount'] ?? $this->attributes['jumlah'] ?? null;
    }

    public function getProviderAttribute(): string
    {
        return $this->attributes['provider'] ?? 'midtrans';
    }

    public function getTransactionIdAttribute(): mixed
    {
        return $this->attributes['transaction_id'] ?? $this->attributes['gateway_transaction_id'] ?? null;
    }

    public function getPaymentTypeAttribute(): mixed
    {
        return $this->attributes['payment_type'] ?? $this->attributes['metode_bayar'] ?? null;
    }

    public function getRedirectUrlAttribute(): mixed
    {
        return $this->attributes['redirect_url'] ?? $this->attributes['payment_url'] ?? null;
    }

    public function setAmountAttribute(mixed $value): void
    {
        $column = Schema::hasColumn($this->getTable(), 'amount') ? 'amount' : 'jumlah';
        $this->attributes[$column] = $value;
    }

    public function setProviderAttribute(mixed $value): void
    {
        if (Schema::hasColumn($this->getTable(), 'provider')) {
            $this->attributes['provider'] = $value;
        }
    }

    public function setTransactionIdAttribute(mixed $value): void
    {
        $column = Schema::hasColumn($this->getTable(), 'transaction_id') ? 'transaction_id' : 'gateway_transaction_id';
        $this->attributes[$column] = $value;
    }

    public function setPaymentTypeAttribute(mixed $value): void
    {
        $column = Schema::hasColumn($this->getTable(), 'payment_type') ? 'payment_type' : 'metode_bayar';
        $this->attributes[$column] = $value;
    }

    public function setRedirectUrlAttribute(mixed $value): void
    {
        $column = Schema::hasColumn($this->getTable(), 'redirect_url') ? 'redirect_url' : 'payment_url';
        $this->attributes[$column] = $value;
    }

    public function setSnapTokenAttribute(mixed $value): void
    {
        if (Schema::hasColumn($this->getTable(), 'snap_token')) {
            $this->attributes['snap_token'] = $value;
        }
    }

    public function setProviderStatusAttribute(mixed $value): void
    {
        if (Schema::hasColumn($this->getTable(), 'provider_status')) {
            $this->attributes['provider_status'] = $value;
        }
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id', 'contract_id');
    }
}
