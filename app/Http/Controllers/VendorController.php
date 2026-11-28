<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class VendorController extends Controller
{
    public function dashboard(Request $request): View
    {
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

    public function contracts(Request $request): View
    {
        $vendor = $request->user();
        $contracts = $vendor->vendorContracts();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $query = (clone $contracts)
            ->with(['client'])
            ->when($search !== '', fn ($builder) => $builder->where(function ($searchBuilder) use ($search): void {
                $searchBuilder
                    ->where('contract_name', 'like', "%{$search}%")
                    ->orWhere('contract_code', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($client) => $client->where('user_name', 'like', "%{$search}%")->orWhere('business_name', 'like', "%{$search}%"));
            }))
            ->when(in_array($status, Contract::STATUSES, true), fn ($builder) => $builder->where('status', $status))
            ->when($from !== '', fn ($builder) => $builder->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($builder) => $builder->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('vendor.contracts', [
            'contracts' => $query,
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'statuses' => Contract::STATUSES,
            'summary' => [
                'pending' => (clone $contracts)->whereIn('status', ['draft', 'pending_review', 'revision'])->count(),
                'approved' => (clone $contracts)->where('status', 'approved')->count(),
                'active' => (clone $contracts)->where('status', 'active')->count(),
                'completed' => (clone $contracts)->where('status', 'completed')->count(),
                'rejected' => (clone $contracts)->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function contractShow(Request $request, Contract $contract): View
    {
        $this->authorizeContract($request, $contract);
        $contract->load(['client', 'vendor', 'payments']);

        return view('vendor.contract-show', ['contract' => $contract]);
    }

    public function updateContractStatus(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorizeContract($request, $contract);
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'revision', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless(in_array($contract->status, ['draft', 'pending_review', 'revision'], true), 409, 'Contract cannot be reviewed in its current status.');
        $previousStatus = $contract->status;
        $contract->update(['status' => $data['status']]);

        if (Schema::hasTable('contract_logs')) {
            DB::table('contract_logs')->insert([
                'contract_id' => $contract->contract_id,
                'user_id' => $request->user()->user_id,
                'aksi' => 'vendor_status_review',
                'status_sebelum' => $previousStatus,
                'status_sesudah' => $data['status'],
                'keterangan' => $data['note'] ?: null,
                'tx_hash' => null,
                'created_at' => now(),
            ]);
        }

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
                    $paymentSearch->where('order_id', 'like', "%{$search}%")
                        ->orWhereHas('contract', fn ($contract) => $contract->where('contract_code', 'like', "%{$search}%"));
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

    public function catalog(Request $request): View
    {
        $vendor = $request->user();
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $status = trim((string) $request->query('status', ''));

        $query = Product::query()
            ->where('vendor_id', $vendor->user_id)
            ->when($search !== '', fn ($builder) => $builder->where(fn ($searchBuilder) => $searchBuilder->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")))
            ->when($category !== '', fn ($builder) => $builder->where('category', $category))
            ->when(in_array($status, ['active', 'inactive', 'out_of_stock'], true), fn ($builder) => $builder->where('status', $status))
            ->orderBy($request->query('sort') === 'price_desc' ? 'unit_price' : 'name', $request->query('sort') === 'price_desc' ? 'desc' : 'asc')
            ->paginate(12)
            ->withQueryString();

        return view('vendor.catalog', [
            'products' => $query,
            'categories' => Product::query()->where('vendor_id', $vendor->user_id)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'search' => $search,
            'category' => $category,
            'status' => $status,
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $data['vendor_id'] = $request->user()->user_id;
        Product::create($data);

        return back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        abort_unless((int) $product->vendor_id === (int) $request->user()->user_id, 403);
        $product->update($this->validateProduct($request));

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function deleteProduct(Request $request, Product $product): RedirectResponse
    {
        abort_unless((int) $product->vendor_id === (int) $request->user()->user_id, 403);
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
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

    private function validateProduct(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->where(fn ($query) => $query->where('vendor_id', $request->user()->user_id))->ignore($request->route('product'), 'product_id')],
            'category' => ['nullable', 'string', 'max:100'],
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999999'],
            'status' => ['required', Rule::in(['active', 'inactive', 'out_of_stock'])],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['status'] = ((int) $data['stock'] === 0) ? 'out_of_stock' : $data['status'];

        return $data;
    }
}
