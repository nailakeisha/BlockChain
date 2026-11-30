<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use kornrunner\Keccak;
use RuntimeException;
use Throwable;
use Web3p\EthereumTx\Transaction;
use Web3p\EthereumUtil\Util;

class SepoliaDocumentRegistry
{
    private const CHAIN_ID = 11155111;

    public function recordDocument(string $documentHash): string
    {
        $documentHash = $this->normalizeHash($documentHash);
        $rpcUrl = $this->rpcUrl();
        $contractAddress = $this->contractAddress();
        $privateKey = $this->privateKey();

        if (! extension_loaded('gmp')) {
            throw new RuntimeException('The PHP GMP extension is required to sign Sepolia transactions.');
        }

        $util = new Util;
        $from = $util->publicKeyToAddress($util->privateKeyToPublicKey($privateKey));
        $chainId = $this->rpc('eth_chainId', [], $rpcUrl);
        if (! is_string($chainId) || strtolower($chainId) !== '0xaa36a7') {
            throw new RuntimeException('The configured RPC endpoint is not connected to Sepolia.');
        }

        $data = $this->calldata('recordDocument(bytes32)', $documentHash);
        $call = [
            'from' => $from,
            'to' => $contractAddress,
            'value' => '0x0',
            'data' => $data,
        ];
        $gasEstimate = $this->rpc('eth_estimateGas', [$call], $rpcUrl);
        $gasPrice = $this->rpc('eth_gasPrice', [], $rpcUrl);
        $nonce = $this->rpc('eth_getTransactionCount', [$from, 'pending'], $rpcUrl);

        foreach (['gasEstimate' => $gasEstimate, 'gasPrice' => $gasPrice, 'nonce' => $nonce] as $name => $value) {
            if (! is_string($value) || preg_match('/^0x[0-9a-f]+$/i', $value) !== 1) {
                throw new RuntimeException("Sepolia RPC returned an invalid {$name} value.");
            }
        }

        $gasLimit = '0x'.dechex((int) ceil(hexdec($gasEstimate) * 1.2));
        try {
            $transaction = new Transaction([
                'nonce' => $nonce,
                'gasPrice' => $gasPrice,
                'gas' => $gasLimit,
                'to' => $contractAddress,
                'value' => '0x0',
                'chainId' => self::CHAIN_ID,
                'data' => $data,
            ]);
            $signedTransaction = $transaction->sign($privateKey);
            if (! str_starts_with($signedTransaction, '0x')) {
                $signedTransaction = '0x'.$signedTransaction;
            }
        } catch (Throwable $exception) {
            throw new RuntimeException('Unable to sign the Sepolia document transaction.', 0, $exception);
        }

        $transactionHash = $this->rpc('eth_sendRawTransaction', [$signedTransaction], $rpcUrl);
        if (! is_string($transactionHash) || preg_match('/^0x[a-f0-9]{64}$/i', $transactionHash) !== 1) {
            throw new RuntimeException('Sepolia RPC returned an invalid transaction hash.');
        }

        return $transactionHash;
    }

    public function verifyDocument(string $documentHash): bool
    {
        $documentHash = $this->normalizeHash($documentHash);
        $result = $this->rpc('eth_call', [[
            'to' => $this->contractAddress(),
            'data' => $this->calldata('verifyDocument(bytes32)', $documentHash),
        ], 'latest'], $this->rpcUrl());

        if (! is_string($result) || preg_match('/^0x[0-9a-f]{64}$/i', $result) !== 1) {
            throw new RuntimeException('Sepolia RPC returned an invalid document verification result.');
        }

        $value = strtolower(substr($result, -1));
        if (! in_array($value, ['0', '1'], true)) {
            throw new RuntimeException('The document verification result is not a boolean value.');
        }

        return $value === '1';
    }

    /**
     * @return array{state: 'pending'|'confirmed'|'failed'|'mismatch', block_number: ?int, timestamp: ?int, event_document_hash: ?string}
     */
    public function inspectTransaction(string $transactionHash, string $documentHash): array
    {
        if (preg_match('/^0x[a-f0-9]{64}$/i', $transactionHash) !== 1) {
            throw new InvalidArgumentException('A transaction hash must be exactly 32 bytes of hexadecimal data.');
        }

        $receipt = $this->rpc('eth_getTransactionReceipt', [$transactionHash], $this->rpcUrl());
        if ($receipt === null) {
            return ['state' => 'pending', 'block_number' => null, 'timestamp' => null, 'event_document_hash' => null];
        }
        if (! is_array($receipt) || ! is_string($receipt['status'] ?? null)) {
            throw new RuntimeException('Sepolia RPC returned an invalid transaction receipt.');
        }
        if (strtolower($receipt['status']) !== '0x1') {
            return ['state' => 'failed', 'block_number' => null, 'timestamp' => null, 'event_document_hash' => null];
        }

        $contractAddress = strtolower($this->contractAddress());
        $eventDocumentHash = null;
        foreach (($receipt['logs'] ?? []) as $log) {
            if (! is_array($log) || strtolower((string) ($log['address'] ?? '')) !== $contractAddress) {
                continue;
            }

            foreach ([...($log['topics'] ?? []), (string) ($log['data'] ?? '')] as $entry) {
                if (! is_string($entry)) {
                    continue;
                }
                preg_match_all('/(?:^|0x)([a-f0-9]{64})(?=$|[^a-f0-9])/i', $entry, $matches);
                foreach ($matches[1] as $candidate) {
                    $eventDocumentHash = strtolower($candidate);
                    if (hash_equals(strtolower($documentHash), $eventDocumentHash)) {
                        break 2;
                    }
                }
            }
        }

        if ($eventDocumentHash === null || ! hash_equals(strtolower($documentHash), $eventDocumentHash)) {
            return ['state' => 'mismatch', 'block_number' => null, 'timestamp' => null, 'event_document_hash' => $eventDocumentHash];
        }
        if (! $this->verifyDocument($documentHash)) {
            return ['state' => 'mismatch', 'block_number' => null, 'timestamp' => null, 'event_document_hash' => $eventDocumentHash];
        }

        $blockNumber = $receipt['blockNumber'] ?? null;
        if (! is_string($blockNumber) || preg_match('/^0x[0-9a-f]+$/i', $blockNumber) !== 1) {
            throw new RuntimeException('Sepolia RPC returned an invalid receipt block number.');
        }
        $block = $this->rpc('eth_getBlockByNumber', [$blockNumber, false], $this->rpcUrl());
        $timestamp = is_array($block) && is_string($block['timestamp'] ?? null)
            && preg_match('/^0x[0-9a-f]+$/i', $block['timestamp']) === 1
                ? hexdec($block['timestamp'])
                : null;
        if (! is_int($timestamp) && ! is_float($timestamp)) {
            throw new RuntimeException('Sepolia RPC did not return the transaction block timestamp.');
        }

        return [
            'state' => 'confirmed',
            'block_number' => hexdec($blockNumber),
            'timestamp' => (int) $timestamp,
            'event_document_hash' => $eventDocumentHash,
        ];
    }

    private function calldata(string $signature, string $documentHash): string
    {
        return '0x'.substr(Keccak::hash($signature, 256), 0, 8).$documentHash;
    }

    private function normalizeHash(string $documentHash): string
    {
        $documentHash = strtolower(preg_replace('/^0x/i', '', trim($documentHash)) ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $documentHash) !== 1) {
            throw new InvalidArgumentException('A document hash must be exactly 32 bytes of hexadecimal data.');
        }

        return $documentHash;
    }

    private function rpcUrl(): string
    {
        $url = config('services.sepolia.rpc_url');
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('A valid HTTPS SEPOLIA_RPC_URL must be configured.');
        }

        return $url;
    }

    private function contractAddress(): string
    {
        $address = config('services.sepolia.contract_address');
        if (! is_string($address) || preg_match('/^0x[a-f0-9]{40}$/i', $address) !== 1) {
            throw new RuntimeException('A valid SEPOLIA_CONTRACT_ADDRESS must be configured.');
        }

        return $address;
    }

    private function privateKey(): string
    {
        $privateKey = config('services.sepolia.private_key');
        if (! is_string($privateKey)) {
            throw new RuntimeException('SEPOLIA_PRIVATE_KEY must be configured.');
        }

        $privateKey = preg_replace('/^0x/i', '', trim($privateKey)) ?? '';
        if (preg_match('/^[a-f0-9]{64}$/i', $privateKey) !== 1 || preg_match('/^0+$/', $privateKey) === 1) {
            throw new RuntimeException('SEPOLIA_PRIVATE_KEY must be a 32-byte hexadecimal private key.');
        }

        return $privateKey;
    }

    private function rpc(string $method, array $params, string $rpcUrl): mixed
    {
        try {
            $response = Http::timeout((int) config('services.sepolia.timeout', 20))
                ->acceptJson()
                ->post($rpcUrl, [
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => $method,
                    'params' => $params,
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException("Unable to reach the Sepolia RPC service for {$method}.", 0, $exception);
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload) || isset($payload['error']) || ! array_key_exists('result', $payload)) {
            throw new RuntimeException("Sepolia RPC request {$method} failed.");
        }

        return $payload['result'];
    }
}
