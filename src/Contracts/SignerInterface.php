<?php

namespace DenSah\PaymentGateway\Contracts;

use Psr\Http\Message\RequestInterface;

interface SignerInterface
{
    public function sign(RequestInterface $request): RequestInterface;
}