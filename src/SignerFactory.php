<?php

namespace DenSah\PaymentGateway;

use DenSah\PaymentGateway\Contracts\SignerInterface;
use DenSah\PaymentGateway\Signers\AmexSigner;
use DenSah\PaymentGateway\Signers\SimpleQuerySigner;
use InvalidArgumentException;

class SignerFactory
{
    public static function make(Config $config): SignerInterface
    {
        $type = strtolower($config->getSignerType());

        switch ($type) {
            case 'amex':
                return new AmexSigner($config);

            case 'simple':
                return new SimpleQuerySigner($config->getHmacSecret());

            default:
                throw new InvalidArgumentException("Unsupported signer type: {$type}");
        }
    }
}