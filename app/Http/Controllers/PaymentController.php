<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\Schema;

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

    public function show(Request $request, int $contract): View|RedirectResponse
    {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        $latestPayment = $record->payments()->latest('payment_id')->first();
        $documentHash = hash('sha256', json_encode($this->canonicalDocumentData($record), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $blockchainRecord = Schema::hasTable('blockchain_records')
            ? DB::table('blockchain_records')->where('contract_id', $record->contract_id)->orderByDesc('waktu')->first()
            : null;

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

    public function finish(Request $request, int $contract): RedirectResponse
    {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        $latestPayment = $record->payments()->latest('payment_id')->first();

        if ($latestPayment
            && $latestPayment->status !== 'paid'
            && is_string(config('services.midtrans.server_key'))
            && config('services.midtrans.server_key') !== '') {
            $endpoint = config('services.midtrans.is_production')
                ? 'https://api.midtrans.com/v2/'.$latestPayment->order_id.'/status'
                : 'https://api.sandbox.midtrans.com/v2/'.$latestPayment->order_id.'/status';

            try {
                $response = Http::timeout((int) config('services.midtrans.timeout', 15))
                    ->withBasicAuth(config('services.midtrans.server_key'), '')
                    ->acceptJson()
                    ->get($endpoint);

                if ($response->successful()) {
                    $status = $this->paymentStatus(
                        (string) $response->json('transaction_status', ''),
                        $response->json('fraud_status'),
                    );
                    if ($status !== null) {
                        DB::transaction(function () use ($latestPayment, $response, $record, $status): void {
                            $resolvedStatus = $latestPayment->status === 'paid'
                                ? 'paid'
                                : $status;
                            $latestPayment->update([
                                'transaction_id' => $response->json('transaction_id') ?? $latestPayment->transaction_id,
                                'provider_status' => $response->json('transaction_status'),
                                'payment_type' => $response->json('payment_type') ?? $latestPayment->payment_type,
                                'status' => $resolvedStatus,
                                'paid_at' => $resolvedStatus === 'paid'
                                    ? ($latestPayment->paid_at ?? now())
                                    : $latestPayment->paid_at,
                            ]);
                            if ($resolvedStatus === 'paid' && in_array($record->status, ['approved', 'awaiting_payment'], true)) {
                                $record->update(['status' => 'paid']);
                            }
                        });
                    }
                }
            } catch (ConnectionException $exception) {
                Log::warning('Unable to synchronize Midtrans payment from finish callback.', [
                    'order_id' => $latestPayment->order_id,
                    'exception' => $exception::class,
                ]);
            }
        }

        $record->refresh();

        if (in_array($record->status, ['paid', 'completed'], true)) {
            return redirect()->route('contracts.document', $record);
        }

        return redirect()->route('contracts.payment.result', $record);
    }

    public function result(Request $request, int $contract): View
    {
        $user = $this->paymentParticipant($request);
        $record = $this->findForUser($user, $contract);
        $payment = $record->payments()->latest('payment_id')->first();

        $state = match ($payment?->status) {
            'paid' => 'success',
            'failed', 'refunded', 'disputed' => 'failed',
            default => 'pending',
        };

        if ($record->status === 'paid' && $payment?->status !== 'paid') {
            $state = 'success';
        }

        return view('contracts.payment-result', [
            'contract' => $record,
            'payment' => $payment,
            'state' => $state,
        ]);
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

    public function notification(Request $request): JsonResponse
    {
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

        DB::transaction(function () use ($payment, $data, $status): void {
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
        });

        return response()->json(['received' => true]);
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

    private function canonicalDocumentData(Contract $contract): array
    {
        return [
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
        ];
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
