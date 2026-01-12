<?php

namespace DenSah\PaymentGateway\Tests\Integration;

use DenSah\PaymentGateway\Config;
use DenSah\PaymentGateway\GatewayClient;
use DenSah\PaymentGateway\SignerFactory;
use Dotenv\Dotenv;
use PHPUnit\Framework\TestCase;

class GatewayTest extends TestCase
{
    protected function setUp(): void
    {
        $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
        $dotenv->load();
    }

    public function testItConnectsToBadSSLUsingMtls()
    {
        if (!isset($_ENV['SSL_CERT_PATH']) || !file_exists($_ENV['SSL_CERT_PATH'])) {
            $this->markTestSkipped('SSL Certs not found in .env - Integration test skipped.');
        }

        $config = Config::fromEnv();

        $signer = SignerFactory::make($config);

        $client = new GatewayClient($config, $signer);

        $response = $client->checkTransaction([
                'transaction_id' => '12345',
                'amount' => '99.99',
        ]);

        $this->assertIsArray($response, "Response should be an array.");

        if (isset($response['raw_response'])) {
            $this->assertStringContainsString(
                    'badssl.com',
                    $response['raw_response'],
                    "The response body should contain 'badssl.com', proving mTLS success."
            );
        } else {
            $this->assertNotEmpty($response);
        }
    }
}