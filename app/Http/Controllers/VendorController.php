<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Payment;
use App\Services\ContractActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use App\Services\VendorApprovalStatus;
use App\Support\StatusPresenter;

class VendorController extends Controller
{
    public function dashboard(Request $request, ContractActivationService $activation): View
    {
        $activation->synchronizeAllForRequest();
        $vendor = $request->user();
        $contracts = $vendor->vendorContracts();
        $contractIds = (clone $contracts)->select('contract_id');
        $payments = Payment::query()->whereIn('contract_id', $contractIds);
        $amountColumn = Schema::hasColumn('payments', 'amount') ? 'amount' : 'jumlah';

        $incoming = (clone $contracts)
            ->whereIn('status', ['draft', 'pending_review', 'revision'])
            ->with(['client'])
            ->latest()
            ->limit(10)
            ->get();

        return view('vendor.dashboard', [
            'incomingContracts' => $incoming,
            'incomingCount' => (clone $contracts)->whereIn('status', ['draft', 'pending_review', 'revision'])->count(),
            'activeCount' => (clone $contracts)->where('status', 'active')->count(),
            'paidValue' => (clone $payments)->where('status', 'paid')->sum($amountColumn),
            'transactionCount' => (clone $payments)->count(),
            'monthlyProjection' => (clone $contracts)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->whereYear('created_at', now()->year)
                ->get(['total_harga', 'created_at']),
        ]);
    }

    public function contracts(Request $request, ContractActivationService $activation): View
    {
        $activation->synchronizeAllForRequest();
        $vendor = $request->user();
        $contracts = $vendor->vendorContracts();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $query = (clone $contracts)
            ->with(['client'])
            ->when($search !== '', fn ($builder) => $builder->where(function ($searchBuilder) use ($search): void {
                $like = '%'.mb_strtolower($search, 'UTF-8').'%';
                $searchBuilder
                    ->whereRaw('LOWER(contract_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(contract_code) LIKE ?', [$like])
                    ->orWhereHas('client', fn ($client) => $client
                        ->whereRaw('LOWER(user_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(business_name) LIKE ?', [$like]));
            }))
            ->when($status === 'scheduled', fn ($builder) => $builder
                ->where('status', 'approved')
                ->whereNotNull('start_date')
                ->whereDate('start_date', '>', Carbon::now('Asia/Jakarta')->toDateString()))
            ->when(in_array($status, Contract::STATUSES, true), fn ($builder) => $builder->where('status', $status))
            ->when($from !== '', fn ($builder) => $builder->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($builder) => $builder->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $query->setCollection($query->getCollection()->map(
            fn (Contract $contract): Contract => $activation->synchronize($contract),
        ));

        return view('vendor.contracts', [
            'contracts' => $query,
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'statuses' => Contract::filterStatuses(),
            'summary' => [
                'pending' => (clone $contracts)->whereIn('status', ['draft', 'pending_review', 'revision'])->count(),
                'approved' => (clone $contracts)->where('status', 'approved')->count(),
                'active' => (clone $contracts)->where('status', 'active')->count(),
                'completed' => (clone $contracts)->where('status', 'completed')->count(),
                'rejected' => (clone $contracts)->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function contractShow(
        Request $request,
        Contract $contract,
        VendorApprovalStatus $vendorApprovalStatus,
        ContractActivationService $activation,
    ): View
    {
        $this->authorizeContract($request, $contract);
        $contract = $activation->synchronize($contract);
        $contract->load(['client', 'vendor', 'payments']);
        $vendorDecision = $vendorApprovalStatus->resolve($contract);

        return view('vendor.contract-show', [
            'contract' => $contract,
            'vendorDecision' => $vendorDecision,
            'hasVendorApproved' => $vendorApprovalStatus->hasEverBeenApproved($contract),
            'paymentStatus' => StatusPresenter::paymentLabel(
                $contract->payments->sortByDesc('payment_id')->first()?->status,
            ),
        ]);
    }

    public function updateContractStatus(
        Request $request,
        Contract $contract,
        ContractActivationService $activation,
    ): RedirectResponse
    {
        $this->authorizeContract($request, $contract);
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'revision', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $activation->recordVendorDecision(
            $contract,
            $data['status'],
            (int) $request->user()->user_id,
            $data['note'] ?? null,
            true,
        );

        return back()->with('success', 'Status kontrak berhasil diperbarui.');
    }

    public function payments(Request $request): View
    {
        $vendor = $request->user();
        $contractIds = (clone $vendor->vendorContracts())->select('contract_id');
        $query = Payment::query()
            ->whereIn('contract_id', $contractIds)
            ->with('contract')
            ->when($request->filled('q'), function ($builder) use ($request): void {
                $search = trim((string) $request->query('q'));
                $builder->where(function ($paymentSearch) use ($search): void {
                    $like = '%'.mb_strtolower($search, 'UTF-8').'%';
                    $paymentSearch->whereRaw('LOWER(order_id) LIKE ?', [$like])
                        ->orWhereHas('contract', fn ($contract) => $contract->whereRaw('LOWER(contract_code) LIKE ?', [$like]));
                });
            })
            ->when(in_array((string) $request->query('status'), ['pending', 'paid', 'failed', 'refunded', 'disputed'], true), fn ($builder) => $builder->where('status', (string) $request->query('status')))
            ->latest('payment_id')
            ->paginate(10)
            ->withQueryString();

        $all = Payment::query()->whereIn('contract_id', $contractIds);
        $amountColumn = Schema::hasColumn('payments', 'amount') ? 'amount' : 'jumlah';

        return view('vendor.payments', [
            'payments' => $query,
            'search' => (string) $request->query('q', ''),
            'status' => (string) $request->query('status', ''),
            'paidCount' => (clone $all)->where('status', 'paid')->count(),
            'pendingCount' => (clone $all)->where('status', 'pending')->count(),
            'paidValue' => (clone $all)->where('status', 'paid')->sum($amountColumn),
            'transactionCount' => (clone $all)->count(),
        ]);
    }

    public function settings(Request $request): View
    {
        return view('vendor.settings', ['vendor' => $request->user()]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_category' => ['required', 'string', 'max:100'],
            'business_address' => ['required', 'string', 'max:2000'],
        ]);
        $request->user()->update($data);

        return back()->with('success', 'Pengaturan toko berhasil disimpan.');
    }

    private function authorizeContract(Request $request, Contract $contract): void
    {
        abort_unless((int) $contract->vendor_id === (int) $request->user()->user_id, 404);
    }

}
