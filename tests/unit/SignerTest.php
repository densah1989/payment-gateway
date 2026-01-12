<?php

namespace DenSah\PaymentGateway\Tests\Unit;

use DenSah\PaymentGateway\Config;
use DenSah\PaymentGateway\Signers\AmexSigner;
use DenSah\PaymentGateway\Signers\SimpleQuerySigner;
use Dotenv\Dotenv;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;

class SignerTest extends TestCase
{
    protected function setUp(): void
    {
        $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
        $dotenv->load();
    }

    /**
     * Test for the Simple Strategy (Stripe-like)
     * Verifies that the X-Signature header is calculated correctly.
     */
    public function testSimpleSignerAddsCorrectSignatureHeader()
    {
        $secret = 'secret';
        $signer = new SimpleQuerySigner($secret);

        $uri = 'https://api.test.com/check?b=2&a=1';
        $request = new Request('GET', $uri);

        $signedRequest = $signer->sign($request);

        $expectedSignature = hash_hmac('sha256', 'a=1&b=2', $secret);

        $this->assertTrue($signedRequest->hasHeader('X-Signature'));
        $this->assertEquals(
                $expectedSignature,
                $signedRequest->getHeaderLine('X-Signature')
        );
    }

    /**
     * Test for the Amex Strategy
     */
    public function testAmexSignerAddsAuthorizationHeader()
    {
        if (!isset($_ENV['SSL_CERT_PATH']) || !file_exists($_ENV['SSL_CERT_PATH'])) {
            $this->markTestSkipped('SSL Certs not found in .env. Skipping Amex header test.');
        }

        $config = Config::fromEnv();

        $signer = new AmexSigner($config);

        $request = new Request('GET', 'https://test.com/api/resource?foo=bar');

        $signedRequest = $signer->sign($request);

        $authHeader = $signedRequest->getHeaderLine('Authorization');

        $this->assertNotEmpty($authHeader, 'Authorization header is missing');

        $clientId = $_ENV['GATEWAY_CLIENT_ID'];
        $this->assertStringStartsWith("MAC id=\"{$clientId}\"", $authHeader);

        $this->assertStringContainsString('ts=', $authHeader);
        $this->assertStringContainsString('nonce=', $authHeader);
        $this->assertStringContainsString('mac=', $authHeader);
    }
}
