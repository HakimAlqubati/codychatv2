<?php

declare(strict_types=1);

namespace Twirp;




final class Context
{
    public const METHOD_NAME = 'method_name';
    public const SERVICE_NAME = 'service_name';
    public const PACKAGE_NAME = 'package_name';
    public const STATUS_CODE = 'status_code';
    public const REQUEST_HEADER = 'request_header';
    public const RESPONSE_HEADER = 'response_header';

    



    public static function methodName(array $ctx): ?string
    {
        if (isset($ctx[self::METHOD_NAME])) {
            return $ctx[self::METHOD_NAME];
        }

        return null;
    }

    


    public static function withMethodName(array $ctx, string $name): array
    {
        $ctx[self::METHOD_NAME] = $name;

        return $ctx;
    }

    



    public static function serviceName(array $ctx): ?string
    {
        if (isset($ctx[self::SERVICE_NAME])) {
            return $ctx[self::SERVICE_NAME];
        }

        return null;
    }

    


    public static function withServiceName(array $ctx, string $name): array
    {
        $ctx[self::SERVICE_NAME] = $name;

        return $ctx;
    }

    








    public static function packageName(array $ctx): ?string
    {
        if (isset($ctx[self::PACKAGE_NAME])) {
            return $ctx[self::PACKAGE_NAME];
        }

        return null;
    }

    


    public static function withPackageName(array $ctx, string $name): array
    {
        $ctx[self::PACKAGE_NAME] = $name;

        return $ctx;
    }

    




    public static function statusCode(array $ctx): ?int
    {
        if (isset($ctx[self::STATUS_CODE])) {
            return $ctx[self::STATUS_CODE];
        }

        return null;
    }

    


    public static function withStatusCode(array $ctx, int $code): array
    {
        $ctx[self::STATUS_CODE] = $code;

        return $ctx;
    }

    



    public static function httpRequestHeaders(array $ctx): array
    {
        if (isset($ctx[self::REQUEST_HEADER])) {
            return $ctx[self::REQUEST_HEADER];
        }

        return [];
    }

    














    public static function withHttpRequestHeaders(array $ctx, array $headers): array
    {
        foreach ($headers as $key => $value) {
            $key = strtolower($key);
            $msg = 'provided header cannot set %s';

            switch ($key) {
                case 'accept':
                    throw new \InvalidArgumentException(sprintf($msg, 'Accept'));
                case 'content-type':
                    throw new \InvalidArgumentException(sprintf($msg, 'Content-Type'));
                case 'twirp-version':
                    throw new \InvalidArgumentException(sprintf($msg, 'Twirp-Version'));
            }
        }

        $ctx[self::REQUEST_HEADER] = $headers;

        return $ctx;
    }

    
















    public static function withHttpResponseHeader(array $ctx, string $key, string $value): array
    {
        if (strtolower($key) === 'content-type') {
            throw new \InvalidArgumentException('header key can not be Content-Type');
        }

        $ctx[self::RESPONSE_HEADER][$key] = $value;

        return $ctx;
    }
}
