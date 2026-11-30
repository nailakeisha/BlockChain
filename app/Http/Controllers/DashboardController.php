<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Services\ContractActivationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ContractActivationService $activation): View|RedirectResponse
    {
        $user = $request->user();
        if ($user?->role === 'vendor') {
            return redirect()->route('vendor.dashboard');
        }
        $activation->synchronizeAllForRequest();
        $userContracts = $user && in_array($user->role, ['client', 'vendor'], true)
            ? $user->contracts()
            : null;
        $needsReview = $userContracts
            ? (clone $userContracts)->whereIn('status', ['draft', 'pending_review', 'revision'])->count()
            : 0;
        $yearStart = now()->startOfYear();
        $yearEnd = now()->endOfYear();
        $yearContracts = $userContracts
            ? (clone $userContracts)->whereBetween('created_at', [$yearStart, now()])
            : null;
        $monthlyContracts = $userContracts
            ? (clone $userContracts)
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->whereNotIn('status', ['cancelled'])
                ->get(['created_at', 'total_harga'])
            : collect();
        $monthlyValues = collect(range(1, 12))->map(function (int $month) use ($monthlyContracts): array {
            $date = Carbon::create(now()->year, $month, 1);
            $value = $monthlyContracts
                ->filter(fn (Contract $contract): bool => $contract->created_at->month === $month)
                ->sum(fn (Contract $contract): float => (float) $contract->total_harga);

            return [
                'label' => $date->translatedFormat('F'),
                'short' => $date->translatedFormat('M'),
                'value' => $value,
            ];
        });
        $recentContracts = $userContracts
            ? (clone $userContracts)->with(['client', 'vendor'])->latest()->limit(5)->get()
            : collect();
        $recentContracts = $recentContracts->map(
            fn (Contract $contract): Contract => $activation->synchronize($contract),
        );
        $counterpartyColumn = $user?->role === 'vendor' ? 'client_id' : 'vendor_id';
        $frequentVendors = $userContracts
            ? (clone $userContracts)
                ->join('users as counterparties', 'contracts.'.$counterpartyColumn, '=', 'counterparties.user_id')
                ->select([])
                ->selectRaw('COALESCE(counterparties.business_name, counterparties.user_name) AS counterparty_name, COUNT(*) AS contract_count')
                ->groupBy('counterparties.business_name', 'counterparties.user_name')
                ->orderByDesc('contract_count')
                ->limit(4)
                ->get()
            : collect();
        $counterpartyLabel = $user?->role === 'vendor' ? 'Klien' : 'Vendor';

        return view('dashboard', [
            'activeContracts' => $userContracts ? (clone $userContracts)->where('status', 'active')->count() : 0,
            'needsReview' => $needsReview,
            'yearToDateValue' => $yearContracts ? (clone $yearContracts)->whereNotIn('status', ['cancelled'])->sum('total_harga') : 0,
            'completedContracts' => $userContracts ? (clone $userContracts)->where('status', 'completed')->count() : 0,
            'recentContracts' => $recentContracts,
            'frequentVendors' => $frequentVendors,
            'counterpartyLabel' => $counterpartyLabel,
            'monthlyValues' => $monthlyValues,
            'maxMonthlyValue' => (float) $monthlyValues->max('value'),
        ]);
    }
}
