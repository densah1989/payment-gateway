<?php

namespace DenSah\PaymentGateway\Signers;

use DenSah\PaymentGateway\Config;
use DenSah\PaymentGateway\Contracts\SignerInterface;
use Psr\Http\Message\RequestInterface;

class AmexSigner implements SignerInterface
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function sign(RequestInterface $request): RequestInterface
    {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(8));
        $method = strtoupper($request->getMethod());
        $uri = $request->getUri();

        $path = $uri->getPath();
        if ($uri->getQuery()) {
            $path .= '?' . $uri->getQuery();
        }

        $path = $path ?: '/';

        $host = $uri->getHost();
        $port = $uri->getPort();

        if (!$port) {
            $port = ($uri->getScheme() === 'https') ? '443' : '80';
        }

        $body = $request->getBody()->getContents();
        $request->getBody()->rewind();

        $macString = "{$timestamp}\n{$nonce}\n{$method}\n{$path}\n{$host}\n{$port}\n{$body}\n";

        $mac = base64_encode(hash_hmac('sha256', $macString, $this->config->getHmacSecret(), true));

        $authHeader = sprintf(
                'MAC id="%s", ts="%s", nonce="%s", mac="%s"',
                $this->config->getClientId(),
                $timestamp,
                $nonce,
                $mac
        );

        return $request->withHeader('Authorization', $authHeader);
    }
}