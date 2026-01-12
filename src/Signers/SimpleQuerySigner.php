<?php

namespace DenSah\PaymentGateway\Signers;

use DenSah\PaymentGateway\Contracts\SignerInterface;
use Psr\Http\Message\RequestInterface;

class SimpleQuerySigner implements SignerInterface
{
    private string $secret;

    public function __construct(string $secret)
    {
        $this->secret = $secret;
    }

    public function sign(RequestInterface $request): RequestInterface
    {
        parse_str($request->getUri()->getQuery(), $data);

        ksort($data);

        $signature = hash_hmac('sha256', http_build_query($data), $this->secret);

        return $request->withHeader('X-Signature', $signature);
    }
}