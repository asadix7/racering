<?php

namespace Tests\Unit;

use App\Services\Payment\Drivers\Idpay;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Request;

final class IdpayCompatibilityTest extends TestCase
{
    public function testSandboxPurchaseAndVerificationPreserveTheIdpayContract(): void
    {
        $history = [];
        $driver = $this->driver([
            new Response(201, [], '{"id":"test-transaction"}'),
            new Response(200, [], '{"track_id":12345,"status":100}'),
        ], $history);

        self::assertSame('test-transaction', $driver->purchase());
        self::assertSame('https://idpay.example.test/sandbox/test-transaction', $driver->pay()->getAction());
        self::assertSame('GET', $driver->pay()->getMethod());

        $receipt = $this->withCallback(fn () => $driver->verify());
        self::assertSame('12345', $receipt->getReferenceId());
        self::assertSame('1', $history[0]['request']->getHeaderLine('X-SANDBOX'));
        self::assertSame(25000, json_decode((string) $history[0]['request']->getBody(), true)['amount']);
        self::assertSame(
            ['id' => 'test-transaction', 'order_id' => 'test-order'],
            json_decode((string) $history[1]['request']->getBody(), true),
        );
    }

    #[DataProvider('failedVerifications')]
    public function testUnsuccessfulVerificationThrows(string $body, int $code): void
    {
        $history = [];
        $driver = $this->driver([new Response(400, [], $body)], $history);
        $driver->getInvoice()->transactionId('test-transaction');

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionCode($code);

        $this->withCallback(fn () => $driver->verify());
    }

    public static function failedVerifications(): array
    {
        return [
            'cancelled or not paid' => ['{"status":1}', 1],
            'provider returned an error' => ['{"error_code":53}', 53],
        ];
    }

    private function driver(array $responses, array &$history): Idpay
    {
        $invoice = new Invoice();
        $invoice->uuid('test-order')->amount(2500);
        $driver = new Idpay($invoice, [
            'merchantId' => 'synthetic-key',
            'apiPurchaseUrl' => 'https://idpay.example.test/payment',
            'apiPaymentUrl' => 'https://idpay.example.test/live/',
            'apiSandboxPaymentUrl' => 'https://idpay.example.test/sandbox/',
            'apiVerificationUrl' => 'https://idpay.example.test/verify',
            'callbackUrl' => 'https://atorit.example.test/callback',
            'currency' => 'T',
            'description' => 'Synthetic payment',
            'sandbox' => true,
        ]);
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::history($history));
        (new ReflectionProperty(Idpay::class, 'client'))->setValue($driver, new Client(['handler' => $handler]));

        return $driver;
    }

    private function withCallback(callable $run): mixed
    {
        $inputs = new ReflectionProperty(Request::class, 'overwrittenMethods');
        $original = $inputs->getValue();
        Request::overwrite('input', static fn ($field) => $field === 'order_id' ? 'test-order' : null);

        try {
            return $run();
        } finally {
            $inputs->setValue(null, $original);
        }
    }
}
