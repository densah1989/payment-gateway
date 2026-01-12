<?php

namespace DenSah\PaymentGateway;

use InvalidArgumentException;

class Config
{
    private string $apiUrl;
    private string $hmacSecret;
    private string $certPath;
    private string $keyPath;
    private string $clientId;
    private string $signerType;
    private ?string $keyPassphrase;

    /**
     * @param  string  $apiUrl  Endpoint URL
     * @param  string  $hmacSecret  Secret for signing
     * @param  string  $certPath  Path to the public client certificate (.pem/.crt)
     * @param  string  $keyPath  Path to the private key
     * @param  string|null  $keyPassphrase  Passphrase for the private key (optional)
     */
    public function __construct(
            string $apiUrl,
            string $clientId,
            string $hmacSecret,
            string $certPath,
            string $keyPath,
            string $signerType,
            ?string $keyPassphrase = null
    ) {
        $this->validateUrl($apiUrl);
        $this->validateFileExists($certPath, 'Certificate');
        $this->validateFileExists($keyPath, 'Private Key');

        if (empty($clientId)) {
            throw new InvalidArgumentException("Client ID cannot be empty");
        }
        $this->clientId = $clientId;

        $this->apiUrl = $apiUrl;
        $this->hmacSecret = $hmacSecret;
        $this->certPath = $certPath;
        $this->keyPath = $keyPath;
        $this->keyPassphrase = $keyPassphrase;
        $this->signerType = $signerType;
    }

    /**
     * Factory method to load configuration directly from Environment Variables.
     * Assumes dotenv has been loaded by the application or test suite.
     */
    public static function fromEnv(): self
    {
        $getEnv = fn($key) => $_ENV[$key] ?? getenv($key);

        $required = ['GATEWAY_URL', 'HMAC_SECRET', 'SSL_CERT_PATH', 'SSL_KEY_PATH'];
        foreach ($required as $key) {
            if (!$getEnv($key)) {
                throw new InvalidArgumentException("Missing required environment variable: {$key}");
            }
        }

        $signerType = $getEnv('SIGNER') ?: 'simple';

        return new self(
                $getEnv('GATEWAY_URL'),
                $getEnv('GATEWAY_CLIENT_ID'),
                $getEnv('HMAC_SECRET'),
                $getEnv('SSL_CERT_PATH'),
                $getEnv('SSL_KEY_PATH'),
                $signerType,
                $getEnv('SSL_KEY_PASSPHRASE') ?: null
        );
    }

    public function getApiUrl(): string
    {
        return $this->apiUrl;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getHmacSecret(): string
    {
        return $this->hmacSecret;
    }

    public function getCertPath(): string
    {
        return $this->certPath;
    }

    public function getKeyPath(): string
    {
        return $this->keyPath;
    }

    public function getKeyPassphrase(): ?string
    {
        return $this->keyPassphrase;
    }

    public function getSignerType(): string
    {
        return $this->signerType;
    }

    private function validateUrl(string $url): void
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException("Invalid API URL: {$url}");
        }
    }

    private function validateFileExists(string $path, string $type): void
    {
        if (!file_exists($path) || !is_readable($path)) {
            throw new InvalidArgumentException("{$type} file not found or not readable at: {$path}");
        }
    }
}
