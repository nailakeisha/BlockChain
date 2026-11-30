<?php

namespace Tests\Feature;

use App\Services\SepoliaDocumentRegistry;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use kornrunner\Keccak;
use Tests\TestCase;

class SepoliaDocumentRegistryTest extends TestCase
{
    public function test_it_calls_verify_document_with_a_bytes32_hash(): void
    {
        $rpcUrl = 'https://sepolia.example.test/rpc';
        $documentHash = str_repeat('a', 64);
        config()->set('services.sepolia.rpc_url', $rpcUrl);
        config()->set('services.sepolia.contract_address', '0x'.str_repeat('b', 40));

        Http::fake([
            $rpcUrl => Http::response([
                'jsonrpc' => '2.0',
                'id' => 1,
                'result' => '0x'.str_repeat('0', 63).'1',
            ]),
        ]);

        $this->assertTrue(app(SepoliaDocumentRegistry::class)->verifyDocument($documentHash));

        Http::assertSent(function ($request) use ($documentHash): bool {
            $payload = $request->data();

            return $payload['method'] === 'eth_call'
                && $payload['params'][0]['data'] === '0x'.substr(
                    Keccak::hash('verifyDocument(bytes32)', 256),
                    0,
                    8,
                ).$documentHash;
        });
    }

    public function test_it_rejects_non_bytes32_document_hashes(): void
    {
        config()->set('services.sepolia.rpc_url', 'https://sepolia.example.test/rpc');
        config()->set('services.sepolia.contract_address', '0x'.str_repeat('b', 40));

        $this->expectException(\InvalidArgumentException::class);
        app(SepoliaDocumentRegistry::class)->verifyDocument('not-a-document-hash');
    }

    public function test_it_requires_a_successful_receipt_matching_event_and_stored_document_hash(): void
    {
        $rpcUrl = 'https://sepolia.example.test/rpc';
        $contractAddress = '0x'.str_repeat('b', 40);
        $documentHash = str_repeat('a', 64);
        config()->set('services.sepolia.rpc_url', $rpcUrl);
        config()->set('services.sepolia.contract_address', $contractAddress);

        Http::fake(function (Request $request) use ($contractAddress, $documentHash, $rpcUrl) {
            $result = match ($request->data()['method']) {
                'eth_getTransactionReceipt' => [
                    'status' => '0x1',
                    'blockNumber' => '0x10',
                    'logs' => [[
                        'address' => $contractAddress,
                        'topics' => ['0x'.$documentHash],
                        'data' => '0x',
                    ]],
                ],
                'eth_call' => '0x'.str_repeat('0', 63).'1',
                'eth_getBlockByNumber' => ['timestamp' => '0x6727a000'],
                default => null,
            };

            return $request->url() === $rpcUrl && $result !== null
                ? Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => $result])
                : Http::response(['error' => ['message' => 'Unexpected RPC request']], 400);
        });

        $inspection = app(SepoliaDocumentRegistry::class)->inspectTransaction(
            '0x'.str_repeat('c', 64),
            $documentHash,
        );

        $this->assertSame('confirmed', $inspection['state']);
        $this->assertSame(16, $inspection['block_number']);
        $this->assertSame($documentHash, $inspection['event_document_hash']);
        Http::assertSentCount(3);
    }

    public function test_it_signs_and_submits_a_record_document_transaction(): void
    {
        if (! extension_loaded('gmp')) {
            $this->markTestSkipped('GMP is required to exercise Ethereum transaction signing.');
        }

        $rpcUrl = 'https://sepolia.example.test/rpc';
        config()->set('services.sepolia.rpc_url', $rpcUrl);
        config()->set('services.sepolia.contract_address', '0x'.str_repeat('b', 40));
        config()->set('services.sepolia.private_key', str_repeat('0', 63).'1');
        $signedTransaction = null;

        Http::fake(function (Request $request) use ($rpcUrl, &$signedTransaction) {
            $payload = $request->data();
            $result = match ($request->data()['method']) {
                'eth_chainId' => '0xaa36a7',
                'eth_estimateGas' => '0x186a0',
                'eth_gasPrice' => '0x3b9aca00',
                'eth_getTransactionCount' => '0x0',
                'eth_sendRawTransaction' => tap('0x'.str_repeat('c', 64), function () use (&$signedTransaction, $payload): void {
                    $signedTransaction = $payload['params'][0];
                }),
                default => null,
            };

            return $request->url() === $rpcUrl && $result !== null
                ? Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => $result])
                : Http::response(['error' => ['message' => 'Unexpected RPC request']], 400);
        });

        $transactionHash = app(SepoliaDocumentRegistry::class)->recordDocument(str_repeat('a', 64));

        $this->assertSame('0x'.str_repeat('c', 64), $transactionHash);
        $this->assertIsString($signedTransaction);
        $this->assertMatchesRegularExpression('/^0x[a-f0-9]+$/i', $signedTransaction);
    }
}
