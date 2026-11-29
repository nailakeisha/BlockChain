<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Payment;
use App\Models\User;
use App\Services\BlockchainDocumentStatus;
use App\Services\ContractDocumentHash;
use App\Services\SepoliaDocumentRegistry;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->paymentParticipant($request);
        $payments = Payment::query()
            ->whereIn('contract_id', (clone $user->contracts())->select('contract_id'))
            ->with('contract')
            ->latest('payment_id')
            ->paginate(10);

        return view('payments.index', ['payments' => $payments]);
    }

    public function show(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        BlockchainDocumentStatus $blockchainStatus,
    ): View|RedirectResponse {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        $latestPayment = $record->payments()->latest('payment_id')->first();
        $documentHash = $documentHasher->forContract($record);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);
        $blockchainRecord = $blockchainStatus->synchronize($blockchainRecord, $documentHash);

        return view('contracts.payment', [
            'contract' => $record,
            'payment' => $latestPayment,
            'canPay' => $user->role === 'client'
                && (int) $record->client_id === (int) $user->user_id
                && in_array($record->status, ['approved', 'awaiting_payment'], true)
                && $latestPayment?->status !== 'paid',
            'midtransConfigured' => filled(config('services.midtrans.server_key')),
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
        ]);
    }

    public function finish(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        SepoliaDocumentRegistry $sepolia,
    ): RedirectResponse {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        $payment = $this->paymentForRequest($request, $record);

        if ($payment) {
            $this->synchronizeMidtransPayment($payment, $record);
        }

        $record->refresh();

        if (in_array($record->status, ['paid', 'completed'], true)) {
            if ($payment?->fresh()->status === 'paid') {
                $this->recordDocumentOnSepolia($record, $documentHasher->forContract($record), $sepolia);
            }

            return redirect()->route('contracts.payment.result', [
                'contract' => $record->contract_id,
                'order_id' => $payment?->order_id,
            ]);
        }

        return redirect()->route('contracts.payment.result', $record);
    }

    public function result(
        Request $request,
        int $contract,
        ContractDocumentHash $documentHasher,
        SepoliaDocumentRegistry $sepolia,
        BlockchainDocumentStatus $blockchainStatus,
    ): View {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        $payment = $this->paymentForRequest($request, $record);
        if ($payment) {
            $this->synchronizeMidtransPayment($payment, $record);
            $record->refresh();
            $payment->refresh();
        }

        $documentHash = $documentHasher->forContract($record);
        if ($payment?->status === 'paid') {
            $this->recordDocumentOnSepolia($record, $documentHash, $sepolia);
        }
        $blockchainTableReady = Schema::hasTable(BlockchainDocumentStatus::TABLE);
        $blockchainRecord = $this->blockchainRecord($record->contract_id);
        $blockchainRecord = $blockchainStatus->synchronize($blockchainRecord, $documentHash);

        $state = match ($payment?->status) {
            'paid' => 'success',
            'failed', 'refunded', 'disputed' => 'failed',
            default => 'pending',
        };

        if (in_array($record->status, ['paid', 'completed'], true) && $payment === null) {
            $state = 'success';
        }

        return view('contracts.payment-result', [
            'contract' => $record,
            'payment' => $payment,
            'state' => $state,
            'documentHash' => $documentHash,
            'blockchainRecord' => $blockchainRecord,
            'blockchainTableReady' => $blockchainTableReady,
        ]);
    }

    private function blockchainRecord(int $contractId): ?object
    {
        return Schema::hasTable(BlockchainDocumentStatus::TABLE)
            ? DB::table(BlockchainDocumentStatus::TABLE)->where('contract_id', $contractId)->orderByDesc('waktu')->first()
            : null;
    }

    public function checkout(Request $request, int $contract): RedirectResponse
    {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        abort_unless($user->role === 'client' && (int) $record->client_id === (int) $user->user_id, 403);
        abort_unless(in_array($record->status, ['approved', 'awaiting_payment'], true), 409, 'Contract must be approved before payment.');

        $latestPayment = $record->payments()->latest('payment_id')->first();
        if ($latestPayment?->status === 'pending' && filled($latestPayment->redirect_url)) {
            return redirect()->away($latestPayment->redirect_url);
        }

        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || $serverKey === '') {
            return back()->withErrors(['payment' => 'Midtrans is not configured. Add MIDTRANS_SERVER_KEY to the local environment first.']);
        }

        $rawAmount = (string) $record->getRawOriginal('total_harga');
        if (! preg_match('/^\d+(?:\.0+)?$/', $rawAmount)) {
            return back()->withErrors(['payment' => 'Midtrans payments require a whole-number amount in IDR. Update the contract amount first.']);
        }

        $amount = (int) explode('.', $rawAmount)[0];
        if ($amount <= 0) {
            return back()->withErrors(['payment' => 'The contract amount must be greater than zero.']);
        }

        $orderId = 'SPK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8));
        $payment = $record->payments()->create([
            'provider' => 'midtrans',
            'order_id' => $orderId,
            'amount' => $amount,
            'status' => 'pending',
        ]);

        $endpoint = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        try {
            $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');
            $response = Http::timeout((int) config('services.midtrans.timeout', 15))
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->post($endpoint, [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $amount,
                    ],
                    'callbacks' => [
                        'finish' => $baseUrl.'/contracts/'.$record->contract_id.'/payment/finish',
                        'unfinish' => $baseUrl.'/contracts/'.$record->contract_id.'/payment/result',
                        'error' => $baseUrl.'/contracts/'.$record->contract_id.'/payment/result',
                    ],
                    'customer_details' => [
                        'first_name' => $user->user_name,
                        'email' => $user->user_email,
                    ],
                    'item_details' => [[
                        'id' => (string) $record->contract_id,
                        'price' => $amount,
                        'quantity' => 1,
                        'name' => Str::limit($record->contract_name, 50, ''),
                    ]],
                ]);
        } catch (ConnectionException $exception) {
            $payment->update(['status' => 'failed']);
            Log::warning('Midtrans checkout connection failed.', [
                'payment_id' => $payment->payment_id,
                'exception' => $exception::class,
            ]);

            return back()->withErrors(['payment' => 'Could not reach Midtrans. Please try again.']);
        }

        $redirectUrl = $response->json('redirect_url');
        $snapToken = $response->json('token');

        if (! $response->successful() || ! is_string($redirectUrl) || ! is_string($snapToken)) {
            $payment->update(['status' => 'failed']);
            Log::warning('Midtrans rejected checkout creation.', [
                'payment_id' => $payment->payment_id,
                'http_status' => $response->status(),
            ]);

            return back()->withErrors(['payment' => 'Midtrans could not start this payment. Please try again or contact support.']);
        }

        DB::transaction(function () use ($payment, $record, $snapToken, $redirectUrl): void {
            $payment->update([
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
            ]);

            if ($record->status === 'approved') {
                $record->update(['status' => 'awaiting_payment']);
            }
        });

        return redirect()->away($redirectUrl);
    }

    public function notification(
        Request $request,
        ContractDocumentHash $documentHasher,
        SepoliaDocumentRegistry $sepolia,
    ): JsonResponse {
        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:64'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'numeric'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_status' => ['required', 'string', 'max:40'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'payment_type' => ['nullable', 'string', 'max:40'],
            'fraud_status' => ['nullable', 'string', 'max:40'],
        ]);

        $serverKey = config('services.midtrans.server_key');
        abort_unless(is_string($serverKey) && $serverKey !== '', 503, 'Midtrans is not configured.');

        $expectedSignature = hash(
            'sha512',
            $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey,
        );
        abort_unless(hash_equals($expectedSignature, $data['signature_key']), 403, 'Invalid Midtrans signature.');

        $payment = Payment::query()->where('order_id', $data['order_id'])->firstOrFail();
        abort_unless(
            number_format((float) $data['gross_amount'], 2, '.', '') === number_format((float) $payment->amount, 2, '.', ''),
            422,
            'Payment amount does not match the order.',
        );

        $status = $this->paymentStatus($data['transaction_status'], $data['fraud_status'] ?? null);

        $resolvedStatus = DB::transaction(function () use ($payment, $data, $status): string {
            $resolvedStatus = match ($payment->status) {
                'paid' => in_array($status, ['refunded', 'disputed'], true) ? $status : 'paid',
                'refunded', 'disputed' => $payment->status,
                default => $status ?? $payment->status,
            };

            $payment->update([
                'transaction_id' => $data['transaction_id'] ?? $payment->transaction_id,
                'provider_status' => $data['transaction_status'],
                'payment_type' => $data['payment_type'] ?? $payment->payment_type,
                'status' => $resolvedStatus,
                'paid_at' => $resolvedStatus === 'paid' ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);

            if ($resolvedStatus === 'paid') {
                $contract = $payment->contract;
                if (in_array($contract->status, ['approved', 'awaiting_payment'], true)) {
                    $contract->update(['status' => 'paid']);
                }
            }

            return $resolvedStatus;
        });

        if ($resolvedStatus === 'paid') {
            $contract = $payment->contract;
            $this->recordDocumentOnSepolia($contract, $documentHasher->forContract($contract), $sepolia);
        }

        return response()->json(['received' => true]);
    }

    private function synchronizeMidtransPayment(Payment $payment, Contract $record): void
    {
        $serverKey = config('services.midtrans.server_key');
        if ($payment->status === 'paid' || ! is_string($serverKey) || $serverKey === '') {
            return;
        }

        $endpoint = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com/v2/'.$payment->order_id.'/status'
            : 'https://api.sandbox.midtrans.com/v2/'.$payment->order_id.'/status';

        try {
            $response = Http::timeout((int) config('services.midtrans.timeout', 15))
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->get($endpoint);
        } catch (ConnectionException $exception) {
            Log::warning('Unable to synchronize Midtrans payment status.', [
                'order_id' => $payment->order_id,
                'exception' => $exception::class,
            ]);

            return;
        }

        if (! $response->successful()) {
            Log::warning('Midtrans status synchronization returned an unsuccessful response.', [
                'order_id' => $payment->order_id,
                'http_status' => $response->status(),
            ]);

            return;
        }

        $status = $this->paymentStatus(
            (string) $response->json('transaction_status', ''),
            $response->json('fraud_status'),
        );
        if ($status === null) {
            return;
        }

        DB::transaction(function () use ($payment, $response, $record, $status): void {
            $resolvedStatus = $payment->status === 'paid' ? 'paid' : $status;
            $payment->update([
                'transaction_id' => $response->json('transaction_id') ?? $payment->transaction_id,
                'provider_status' => $response->json('transaction_status'),
                'payment_type' => $response->json('payment_type') ?? $payment->payment_type,
                'status' => $resolvedStatus,
                'paid_at' => $resolvedStatus === 'paid' ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);

            if ($resolvedStatus === 'paid' && in_array($record->status, ['approved', 'awaiting_payment'], true)) {
                $record->update(['status' => 'paid']);
            }
        });
    }

    private function recordDocumentOnSepolia(
        Contract $contract,
        string $documentHash,
        SepoliaDocumentRegistry $sepolia,
    ): void {
        if (! Schema::hasTable(BlockchainDocumentStatus::TABLE)) {
            Log::error('Sepolia document registration requires the sepolia_document_records migration.', [
                'contract_id' => $contract->contract_id,
            ]);

            return;
        }

        $identity = [
            'contract_id' => $contract->contract_id,
            'doc_hash' => $documentHash,
        ];
        $hasCreatedAt = Schema::hasColumn(BlockchainDocumentStatus::TABLE, 'created_at');
        $hasUpdatedAt = Schema::hasColumn(BlockchainDocumentStatus::TABLE, 'updated_at');
        $shouldSubmit = DB::transaction(function () use ($identity, $hasCreatedAt, $hasUpdatedAt): bool {
            $record = DB::table(BlockchainDocumentStatus::TABLE)
                ->where($identity)
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                $values = [
                    ...$identity,
                    'tx_hash' => null,
                    'status' => 'submitting',
                    'waktu' => null,
                ];
                if ($hasCreatedAt) {
                    $values['created_at'] = now();
                }
                if ($hasUpdatedAt) {
                    $values['updated_at'] = now();
                }

                $inserted = DB::table(BlockchainDocumentStatus::TABLE)->insertOrIgnore($values);
                if ($inserted > 0) {
                    return true;
                }

                $record = DB::table(BlockchainDocumentStatus::TABLE)
                    ->where($identity)
                    ->lockForUpdate()
                    ->first();
            }

            if ($record === null) {
                throw new \RuntimeException('Unable to prepare a Sepolia document record.');
            }

            if (in_array($record->status, ['submitted', 'confirmed'], true) && filled($record->tx_hash)) {
                return false;
            }

            if ($record->status === 'submitting'
                && $hasUpdatedAt
                && isset($record->updated_at)
                && Carbon::parse($record->updated_at)->isAfter(now()->subMinutes(2))) {
                return false;
            }

            $values = [
                'tx_hash' => null,
                'status' => 'submitting',
                'waktu' => null,
            ];
            if ($hasUpdatedAt) {
                $values['updated_at'] = now();
            }

            DB::table(BlockchainDocumentStatus::TABLE)
                ->where($identity)
                ->update($values);

            return true;
        });

        if (! $shouldSubmit) {
            return;
        }

        try {
            $transactionHash = $sepolia->recordDocument($documentHash);
        } catch (\RuntimeException|\InvalidArgumentException $exception) {
            $values = [
                'status' => 'failed',
                'waktu' => now(),
            ];
            if ($hasUpdatedAt) {
                $values['updated_at'] = now();
            }

            DB::table(BlockchainDocumentStatus::TABLE)
                ->where($identity)
                ->update($values);

            Log::error('Sepolia document registration failed after Midtrans payment succeeded.', [
                'contract_id' => $contract->contract_id,
                'exception' => $exception::class,
                'reason' => $exception->getMessage(),
            ]);

            return;
        }

        $values = [
            'tx_hash' => $transactionHash,
            'status' => 'submitted',
            'waktu' => now(),
        ];
        if ($hasUpdatedAt) {
            $values['updated_at'] = now();
        }

        DB::table(BlockchainDocumentStatus::TABLE)
            ->where($identity)
            ->update($values);
    }

    private function paymentParticipant(Request $request): User
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['client', 'vendor'], true), 403);

        return $user;
    }

    private function findForUser(User $user, int $contract): Contract
    {
        return $user->contracts()->findOrFail($contract);
    }

    private function paymentForRequest(Request $request, Contract $contract): ?Payment
    {
        $orderId = $request->query('order_id');
        if ($orderId === null) {
            return $contract->payments()->latest('payment_id')->first();
        }

        abort_unless(is_string($orderId) && $orderId !== '' && strlen($orderId) <= 64, 404);

        return $contract->payments()->where('order_id', $orderId)->firstOrFail();
    }

    private function paymentStatus(string $transactionStatus, ?string $fraudStatus): ?string
    {
        return match ($transactionStatus) {
            'capture' => $fraudStatus === 'accept' ? 'paid' : 'pending',
            'settlement' => $fraudStatus !== 'deny' ? 'paid' : 'failed',
            'pending' => 'pending',
            'deny', 'cancel', 'expire', 'failure' => 'failed',
            'refund', 'partial_refund' => 'refunded',
            'chargeback', 'partial_chargeback' => 'disputed',
            default => null,
        };
    }
}
