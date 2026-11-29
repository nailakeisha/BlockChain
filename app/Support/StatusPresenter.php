<?php

namespace App\Support;

final class StatusPresenter
{
    private const STATUSES = [
        'draft' => ['label' => 'draft', 'color' => 'neutral'],
        'submitted' => ['label' => 'submitted', 'color' => 'info'],
        'pending_review' => ['label' => 'under_review', 'color' => 'primary'],
        'under_review' => ['label' => 'under_review', 'color' => 'primary'],
        'revision' => ['label' => 'revision_requested', 'color' => 'warning'],
        'revision_requested' => ['label' => 'revision_requested', 'color' => 'warning'],
        'revised' => ['label' => 'revised', 'color' => 'info-soft'],
        'approved' => ['label' => 'approved', 'color' => 'warning'],
        'awaiting_payment' => ['label' => 'waiting_payment', 'color' => 'warning'],
        'paid' => ['label' => 'paid', 'color' => 'success-soft'],
        'pending_blockchain' => ['label' => 'pending_blockchain', 'color' => 'purple'],
        'submitting' => ['label' => 'pending_blockchain', 'color' => 'purple'],
        'active' => ['label' => 'active', 'color' => 'success'],
        'completed' => ['label' => 'completed', 'color' => 'success-soft'],
        'rejected' => ['label' => 'rejected', 'color' => 'danger'],
        'blockchain_failed' => ['label' => 'blockchain_failed', 'color' => 'danger'],
        'failed' => ['label' => 'failed', 'color' => 'danger'],
        'pending' => ['label' => 'pending', 'color' => 'warning'],
        'confirmed' => ['label' => 'confirmed', 'color' => 'success-soft'],
        'verified' => ['label' => 'verified', 'color' => 'success-soft'],
        'unverified' => ['label' => 'unverified', 'color' => 'neutral'],
        'cancelled' => ['label' => 'cancelled', 'color' => 'neutral'],
        'refunded' => ['label' => 'refunded', 'color' => 'info'],
        'disputed' => ['label' => 'disputed', 'color' => 'danger'],
        'inactive' => ['label' => 'inactive', 'color' => 'neutral'],
        'out_of_stock' => ['label' => 'out_of_stock', 'color' => 'danger'],
        'client' => ['label' => 'client', 'color' => 'neutral'],
        'vendor' => ['label' => 'vendor', 'color' => 'neutral'],
        'admin' => ['label' => 'admin', 'color' => 'neutral'],
        'full_payment' => ['label' => 'full_payment', 'color' => 'neutral'],
        'installment' => ['label' => 'installment', 'color' => 'neutral'],
    ];

    public static function label(string $status): string
    {
        $key = self::STATUSES[$status]['label'] ?? 'unknown';

        return __('status.'.$key);
    }

    public static function color(string $status): string
    {
        return self::STATUSES[$status]['color'] ?? 'neutral';
    }
}
