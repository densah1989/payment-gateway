<?php

namespace DenSah\PaymentGateway;

use DenSah\PaymentGateway\Contracts\SignerInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;

class GatewayClient
{
    private Client $httpClient;
    private SignerInterface $signer;
    private Config $config;

    public function __construct(Config $config, SignerInterface $signer)
    {
        $this->config = $config;
        $this->signer = $signer;

        $this->httpClient = new Client([
                'cert' => $this->config->getCertPath(),
                'ssl_key' => [
                        $this->config->getKeyPath(),
                        $this->config->getKeyPassphrase(),
                ],
                'verify' => true,
        ]);
    }

    public function checkTransaction(array $data): array
    {
        $queryString = http_build_query($data, '', '&', PHP_QUERY_RFC3986);
        $url = $this->config->getApiUrl() . '?' . $queryString;

        $request = new Request('GET', $url, [
                'Accept' => 'application/json'
        ]);

        $signedRequest = $this->signer->sign($request);

        try {
            $response = $this->httpClient->send($signedRequest);

            if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
                throw new \Exception("Gateway returned error: " . $response->getStatusCode());
            }

            $body = $response->getBody()->getContents();
            $decoded = json_decode($body, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['raw_response' => $body];
            }

            return $decoded ?? [];

        } catch (GuzzleException $e) {
            throw new \Exception("Connection failed: " . $e->getMessage());
        }
    }
}
