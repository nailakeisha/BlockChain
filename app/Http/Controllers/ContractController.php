<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Services\ContractActivationService;
use App\Services\VendorApprovalStatus;
use App\Support\StatusPresenter;

class ContractController extends Controller
{
    public function index(Request $request, ContractActivationService $activation): View
    {
        $activation->synchronizeAllForRequest();
        $user = $this->contractParticipant($request);
        $userContracts = $user->contracts();
        $counterpartyRelation = $user->role === 'vendor' ? 'client' : 'vendor';
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $contracts = (clone $userContracts)
            ->with(['client', 'vendor'])
            ->when($query !== '', function ($builder) use ($query, $counterpartyRelation): void {
                $builder->where(function ($search) use ($query, $counterpartyRelation): void {
                    $like = '%'.mb_strtolower($query, 'UTF-8').'%';
                    $search->whereRaw('LOWER(contract_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(contract_code) LIKE ?', [$like]);
                    $search->orWhereHas($counterpartyRelation, function ($counterparty) use ($query): void {
                        $like = '%'.mb_strtolower($query, 'UTF-8').'%';
                        $counterparty->whereRaw('LOWER(user_name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(business_name) LIKE ?', [$like]);
                    });
                });
            })
            ->when($status === 'scheduled', fn ($builder) => $builder
                ->where('status', 'approved')
                ->whereNotNull('start_date')
                ->whereDate('start_date', '>', Carbon::now('Asia/Jakarta')->toDateString()))
            ->when(in_array($status, Contract::STATUSES, true), fn ($builder) => $builder->where('status', $status))
            ->latest()
            ->orderByDesc('contract_id')
            ->paginate(10)
            ->withQueryString();
        $contracts->setCollection($contracts->getCollection()->map(
            fn (Contract $contract): Contract => $activation->synchronize($contract),
        ));

        return view('contracts.index', [
            'contracts' => $contracts,
            'search' => $query,
            'status' => $status,
            'counterpartyLabel' => $counterpartyRelation === 'vendor' ? 'Vendor' : 'Client',
            'summary' => [
                'total' => (clone $userContracts)->count(),
                'active' => (clone $userContracts)->where('status', 'active')->count(),
                'pending' => (clone $userContracts)->whereIn('status', ['draft', 'pending_review', 'revision'])->count(),
                'completed' => (clone $userContracts)->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->contractParticipant($request);
        $counterparties = $this->counterparties($user);
        $requestedVendorId = $request->query('vendor_id');
        $selectedCounterpartyId = $user->role === 'client'
            && is_scalar($requestedVendorId)
            && ctype_digit((string) $requestedVendorId)
            && $counterparties->contains(fn (User $counterparty): bool => (string) $counterparty->user_id === (string) $requestedVendorId)
                ? (string) $requestedVendorId
                : null;
        return view('contracts.form', [
            'contract' => new Contract,
            'counterparties' => $counterparties,
            'counterpartyRole' => $user->role === 'vendor' ? 'client' : 'vendor',
            'selectedCounterpartyId' => $selectedCounterpartyId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->contractParticipant($request);
        $data = $this->validatedContract($request);
        $data['contract_code'] = 'CT-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        $counterpartyId = $data['counterparty_id'];
        unset($data['counterparty_id']);
        $data[$user->role === 'vendor' ? 'client_id' : 'vendor_id'] = $counterpartyId;

        $saveAsDraft = $request->input('intent') === 'draft';
        $data['status'] = $user->role === 'client' && ! $saveAsDraft
            ? 'pending_review'
            : 'draft';
        $contract = $user->contracts()->create($data);

        $redirectRoute = 'contracts.show';

        return redirect()->route($redirectRoute, $contract)
            ->with('success', $saveAsDraft
                ? 'Kontrak berhasil disimpan sebagai draf.'
                : 'Kontrak diajukan kepada Vendor dan sedang menunggu persetujuan.');
    }

    public function show(
        Request $request,
        int $contract,
        VendorApprovalStatus $vendorApprovalStatus,
        ContractActivationService $activation,
    ): View
    {
        $user = $this->contractParticipant($request);

        $record = $this->findForUser($user, $contract);
        $record = $activation->synchronize($record);
        $vendorDecision = $vendorApprovalStatus->resolve($record);
        $isContractLocked = $this->contractIsLocked($record, $vendorApprovalStatus);

        return view('contracts.show', [
            'contract' => $record,
            'canEditContract' => $user->role === 'client' && ! $isContractLocked,
            'isContractLocked' => $isContractLocked,
            'hasVendorApproved' => $vendorApprovalStatus->hasEverBeenApproved($record),
            'vendorDecision' => $vendorDecision,
            'paymentStatus' => StatusPresenter::paymentLabel(
                $record->payments()->latest('payment_id')->value('status'),
            ),
        ]);
    }

    public function edit(
        Request $request,
        int $contract,
        VendorApprovalStatus $vendorApprovalStatus,
    ): View
    {
        $user = $this->contractParticipant($request);
        $record = $this->findForUser($user, $contract);
        abort_unless(
            ! $this->contractIsLocked($record, $vendorApprovalStatus),
            409,
            'Kontrak yang sudah disetujui Vendor atau tercatat pada blockchain tidak dapat diubah.',
        );

        return view('contracts.form', [
            'contract' => $record,
            'counterparties' => $this->counterparties($user),
            'counterpartyRole' => $user->role === 'vendor' ? 'client' : 'vendor',
            'selectedCounterpartyId' => null,
        ]);
    }

    public function update(
        Request $request,
        int $contract,
        VendorApprovalStatus $vendorApprovalStatus,
    ): RedirectResponse
    {
        $user = $this->contractParticipant($request);
        $existingRecord = $this->findForUser($user, $contract);
        abort_unless(
            ! $this->contractIsLocked($existingRecord, $vendorApprovalStatus),
            409,
            'Kontrak yang sudah disetujui Vendor atau tercatat pada blockchain tidak dapat diubah.',
        );

        $data = $this->validatedContract($request);
        $counterpartyId = $data['counterparty_id'];
        unset($data['counterparty_id']);
        $data[$user->role === 'vendor' ? 'client_id' : 'vendor_id'] = $counterpartyId;
        $record = DB::transaction(function () use ($user, $contract, $data, $vendorApprovalStatus): Contract {
            $record = $user->contracts()
                ->whereKey($contract)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(
                ! $this->contractIsLocked($record, $vendorApprovalStatus),
                409,
                'Kontrak yang sudah disetujui Vendor atau tercatat pada blockchain tidak dapat diubah.',
            );
            $record->update($data);

            return $record;
        });

        return redirect()->route('contracts.show', $record)->with('success', 'Kontrak berhasil diperbarui.');
    }

    public function updateStatus(
        Request $request,
        int $contract,
        ContractActivationService $activation,
    ): RedirectResponse
    {
        $user = $this->contractParticipant($request);
        abort_unless($user->role === 'vendor', 403, 'Only vendors can review contract status.');
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'revision', 'rejected'])],
        ]);
        $record = $this->findForUser($user, $contract);
        abort_unless(in_array($record->status, ['draft', 'pending_review', 'revision'], true), 409, 'Contract cannot be reviewed in its current status.');
        $activation->recordVendorDecision($record, $data['status'], (int) $user->user_id);

        return back()->with('success', 'Contract status updated.');
    }

    private function contractParticipant(Request $request): User
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);

        return $user;
    }

    private function findForUser(User $user, int $contract): Contract
    {
        return $user->contracts()->with(['client', 'vendor'])->findOrFail($contract);
    }

    private function contractIsLocked(
        Contract $contract,
        VendorApprovalStatus $vendorApprovalStatus,
    ): bool
    {
        if ($vendorApprovalStatus->hasEverBeenApproved($contract)) {
            return true;
        }

        $storedHash = $contract->getAttribute('document_hash');
        if (is_string($storedHash) && preg_match('/^[a-f0-9]{64}$/i', $storedHash) === 1) {
            return true;
        }

        return Schema::hasTable('sepolia_document_records')
            && DB::table('sepolia_document_records')
                ->where('contract_id', $contract->contract_id)
                ->whereNotNull('tx_hash')
                ->exists();
    }

    private function counterparties(User $user)
    {
        $role = $user->role === 'vendor' ? 'client' : 'vendor';

        return User::query()
            ->where('role', $role)
            ->orderBy('user_name')
            ->get(['user_id', 'user_name', 'business_name']);
    }

    private function validatedContract(Request $request): array
    {
        $counterpartyRole = $request->user()->role === 'vendor' ? 'client' : 'vendor';
        $items = $request->input('items');
        if (is_array($items)) {
            $items = array_values(array_filter($items, function ($item): bool {
                if (! is_array($item)) {
                    return false;
                }

                return collect($item)->contains(
                    fn ($value): bool => is_scalar($value) && trim((string) $value) !== '',
                );
            }));
        }

        $request->merge(['items' => $items ?: null]);

        $data = $request->validate([
            'contract_name' => ['required', 'string', 'max:150'],
            'contract_template' => ['nullable', 'string', 'max:100'],
            'counterparty_id' => [
                'required',
                'integer',
                Rule::exists('users', 'user_id')->where(fn ($query) => $query->where('role', $counterpartyRole)),
            ],
            'total_harga' => ['required_without:items', 'nullable', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'items' => ['nullable', 'array', 'max:30'],
            'items.*.name' => ['required_with:items', 'string', 'max:150'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', Rule::when($request->filled('start_date'), ['after_or_equal:start_date'])],
            'jadwal_kirim' => ['nullable', 'date'],
            'delivery_time' => ['nullable', 'string', 'max:50'],
            'delivery_address' => ['nullable', 'string', 'max:5000'],
            'delivery_notes' => ['nullable', 'string', 'max:5000'],
            'payment_scheme' => ['nullable', 'string', Rule::in(['full_payment', 'installment'])],
            'payment_due_date' => ['nullable', 'date'],
            'syarat_bayar' => ['nullable', 'string', 'max:10000'],
            'penalty_clause' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:10000'],
        ]);

        $data['items'] = collect($data['items'] ?? [])->map(function (array $item): array {
            $quantity = (float) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];

            return [
                'name' => $item['name'],
                'unit' => $item['unit'] ?? '',
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => round($quantity * $unitPrice, 2),
            ];
        })->all();

        if ($data['items'] !== []) {
            $data['total_harga'] = number_format(
                collect($data['items'])->sum('subtotal'),
                2,
                '.',
                '',
            );
        }

        $data['payment_scheme'] = $data['payment_scheme'] ?? 'full_payment';

        return $data;
    }
}
