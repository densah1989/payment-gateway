# Payment Gateway Client Library

A PHP library for integrating with payment gateways using secure SSL client certificate authentication and multiple signature methods.

## Features

- **Multiple Signature Types**: Supports both simple query signing and AMEX MAC-based authentication
- **SSL Client Certificates**: Secure communication using client certificate authentication
- **Environment Configuration**: Easy configuration via environment variables or direct instantiation
- **PSR-7 Compatible**: Uses PSR-7 HTTP message interfaces
- **Extensible**: Plugin architecture for custom signers

## Requirements

- PHP 8.0 or higher
- SSL client certificate and private key files
- Guzzle HTTP client
- vlucas/phpdotenv (for environment variable support)

## Installation

Install via Composer:

`bash composer require densah1989/payment-gateway`

## Manual installation

1. Clone the repository:
   ```bash
   git clone [https://github.com/densah1989/payment-gateway.git](https://github.com/densah1989/payment-gateway.git)
   cd payment-gateway
   
2. Install dependencies:
   ```bash
   composer install
   
3. Configuration & Testing

   This package interacts with BadSSL for mTLS verification.

   - Download the client certificate and key from [BadSSL](https://badssl.com/download/).
   - Extract/Split the .pem file into badssl.com-client-cert.pem and badssl.com-client-key.pem.
   - Place them in the certs/ directory.

## Configuration

### Environment Variables

Create a `.env` file based on the provided example:
```.dotenv
GATEWAY_URL=https://your-gateway-endpoint.com/
GATEWAY_CLIENT_ID=your_client_id
HMAC_SECRET=your_secret_key
SSL_CERT_PATH=./certs/client-cert.pem 
SSL_KEY_PATH=./certs/client-key.pem 
SSL_KEY_PASSPHRASE=your_key_passphrase 
SIGNER=amex
```

**Required Environment Variables:**
- `GATEWAY_URL` - The payment gateway API endpoint
- `GATEWAY_CLIENT_ID` - Your client identifier
- `HMAC_SECRET` - Secret key for request signing
- `SSL_CERT_PATH` - Path to your SSL client certificate (.pem/.crt)
- `SSL_KEY_PATH` - Path to your private key file

**Optional Environment Variables:**
- `SSL_KEY_PASSPHRASE` - Passphrase for the private key (if required)
- `SIGNER` - Signature method (`simple` or `amex`, defaults to `simple`)

## Usage

### Basic Usage with Environment Configuration

```php
<?php

require_once 'vendor/autoload.php';

use DenSah\PaymentGateway\Config;
use DenSah\PaymentGateway\GatewayClient;
use DenSah\PaymentGateway\SignerFactory;
use Dotenv\Dotenv;

// Load environment variables (if using .env file)
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Load configuration from environment variables
$config = Config::fromEnv();

// Create signer based on configuration
$signer = SignerFactory::make($config);

// Initialize the gateway client
$client = new GatewayClient($config, $signer);

// Check a transaction
$result = $client->checkTransaction([
    'transaction_id' => 'TXN123456',
    'merchant_id' => 'MERCHANT001'
]);

print_r($result);
```

## Signature Methods

### Simple Query Signer

The simple signer creates an HMAC-SHA256 signature of the query parameters:

```php
// Automatically used when SIGNER=simple
$config = new Config(..., signerType: 'simple')
```

### AMEX Signer

The AMEX signer implements MAC-based authentication with timestamp and nonce:

```php
// Automatically used when SIGNER=amex
$config = new Config(..., signerType: 'amex');
```

## Error Handling

The library throws exceptions for various error conditions:

- `InvalidArgumentException` - For invalid configuration parameters
- `Exception` - For HTTP connection errors or gateway responses

```php
try { 
    result $this->client->checkTransaction(data);
} catch (InvalidArgumentExceptione) {
    echo "Configuration error: " . e->getMessage(); 
} catch (Exceptione) { 
    echo "Request error: " . $e->getMessage(); 
}
```

## SSL Certificate Setup

1. Obtain your SSL client certificate and private key from your payment gateway provider
2. Place the files in a secure location (e.g., `./certs/` directory)
3. Ensure the files are readable by your PHP process
4. Update your configuration with the correct paths

## Testing

Run the test suite:

```bash
./vendor/bin/phpunit
```

### Important: rename `tests/.env.test` to `tests/.env` before testing! ###

## Security Considerations
- **Certificate Storage**: Store SSL certificates securely and restrict file permissions
- **Environment Variables**: Use secure methods to manage environment variables in production
- **HTTPS Only**: Always use HTTPS endpoints for production environments
- **Key Rotation**: Regularly rotate your HMAC secrets and SSL certificates

## Architecture
The library follows a clean architecture pattern:
- **Config**: Configuration management with validation
- **SignerInterface**: Contract for request signing implementations
- **SignerFactory**: Factory pattern for signer instantiation
- **GatewayClient**: Main client for API communication

## Contributing
1. Fork the repository
2. Create a feature branch
3. Add tests for new functionality
4. Ensure all tests pass
5. Submit a pull request
