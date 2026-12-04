<?php
 
 

declare(strict_types=1);

namespace Livekit;

use Google\Protobuf\Internal\Message;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Twirp\Context;
use Twirp\Error;
use Twirp\ErrorCode;







abstract class IngressAbstractClient
{
    


    protected $addr;

    


    protected $httpClient;

    


    protected $requestFactory;

    


    protected $streamFactory;

    


    protected $prefix;

    public function __construct(
        $addr,
        ClientInterface $httpClient = null,
        RequestFactoryInterface $requestFactory = null,
        StreamFactoryInterface $streamFactory = null,
        string $prefix = '/twirp'
    ) {
        if ($httpClient === null) {
            $httpClient = Psr18ClientDiscovery::find();
        }

        if ($requestFactory === null) {
            $requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        }

        if ($streamFactory === null) {
            $streamFactory = Psr17FactoryDiscovery::findStreamFactory();
        }

        $this->addr = $this->urlBase($addr);
        $this->httpClient = $httpClient;
        $this->requestFactory = $requestFactory;
        $this->streamFactory = $streamFactory;
        $this->prefix = ltrim(rtrim($prefix, '/'), '/');
    }

    


    public function CreateIngress(array $ctx, \Livekit\CreateIngressRequest $in): \Livekit\IngressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Ingress');
        $ctx = Context::withMethodName($ctx, 'CreateIngress');

        $out = new \Livekit\IngressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Ingress/CreateIngress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Ingress/CreateIngress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function UpdateIngress(array $ctx, \Livekit\UpdateIngressRequest $in): \Livekit\IngressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Ingress');
        $ctx = Context::withMethodName($ctx, 'UpdateIngress');

        $out = new \Livekit\IngressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Ingress/UpdateIngress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Ingress/UpdateIngress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListIngress(array $ctx, \Livekit\ListIngressRequest $in): \Livekit\ListIngressResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Ingress');
        $ctx = Context::withMethodName($ctx, 'ListIngress');

        $out = new \Livekit\ListIngressResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Ingress/ListIngress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Ingress/ListIngress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function DeleteIngress(array $ctx, \Livekit\DeleteIngressRequest $in): \Livekit\IngressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Ingress');
        $ctx = Context::withMethodName($ctx, 'DeleteIngress');

        $out = new \Livekit\IngressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Ingress/DeleteIngress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Ingress/DeleteIngress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    abstract protected function doRequest(array $ctx, string $url, Message $in, Message $out): void;

    


    protected function newRequest(array $ctx, string $url, string $reqBody, string $contentType): RequestInterface
    {
        $body = $this->streamFactory->createStream($reqBody);

        $req = $this->requestFactory->createRequest('POST', $url);

        $headers = Context::httpRequestHeaders($ctx);

        foreach ($headers as $key => $value) {
            $req = $req->withHeader($key, $value);
        }

        return $req
            ->withBody($body)
            ->withHeader('Accept', $contentType)
            ->withHeader('Content-Type', $contentType)
            ->withHeader('Twirp-Version', 'v8.1.0')
            ->withHeader('TwirPHP-Version', '0.8.1')
        ;
    }

    


    protected function clientError(string $desc, \Throwable $e): TwirpError
    {
        return TwirpError::newError(ErrorCode::Internal, sprintf('%s: %s', $desc, $e->getMessage()), $e);
    }

    





    protected function errorFromResponse(ResponseInterface $resp): TwirpError
    {
        $statusCode = $resp->getStatusCode();
        $statusText = $resp->getReasonPhrase();

        if ($this->isHttpRedirect($statusCode)) {
             
             
             
            $location = $resp->getHeaderLine('Location');
            $msg = sprintf(
                'unexpected HTTP status code %d "%s" received, Location="%s"',
                $statusCode,
                $statusText,
                $location
            );

            return $this->twirpErrorFromIntermediary($statusCode, $msg, $location);
        }

        $body = (string)$resp->getBody();

        $rawError = json_decode($body, true);
        if ($rawError === null) {
            $msg = sprintf('error from intermediary with HTTP status code %d "%s"', $statusCode, $statusText);

            return $this->twirpErrorFromIntermediary($statusCode, $msg, $body);
        }

        $rawError = $rawError + ['code' => '', 'msg' => '', 'meta' => []];

        if (ErrorCode::isValid($rawError['code']) === false) {
            $msg = 'invalid type returned from server error response: '.$rawError['code'];

            return TwirpError::newError(ErrorCode::Internal, $msg);
        }

        $error = TwirpError::newError($rawError['code'], $rawError['msg']);

        foreach ($rawError['meta'] as $key => $value) {
           $error->setMeta($key, $value);
        }

        return $error;
    }

    




    protected function twirpErrorFromIntermediary(int $status, string $msg, string $bodyOrLocation): TwirpError
    {
        if ($this->isHttpRedirect($status)) {
            $code = ErrorCode::Internal;
        } else {
            switch ($status) {
                case 400:  
                    $code = ErrorCode::Internal;
                    break;
                case 401:  
                    $code = ErrorCode::Unauthenticated;
                    break;
                case 403:  
                    $code = ErrorCode::PermissionDenied;
                    break;
                case 404:  
                    $code = ErrorCode::BadRoute;
                    break;
                case 429:  
                    $code = ErrorCode::ResourceExhausted;
                    break;
                case 502:  
                case 503:  
                case 504:  
                    $code = ErrorCode::Unavailable;
                    break;
                default:  
                    $code = ErrorCode::Unknown;
                    break;
            }
        }

        $error = TwirpError::newError($code, $msg);
        $error->setMeta('http_error_from_intermediary', 'true');
        $error->setMeta('status_code', (string)$status);

        if ($this->isHttpRedirect($status)) {
            $error->setMeta('location', $bodyOrLocation);
        } else {
            $error->setMeta('body', $bodyOrLocation);
        }

        return $error;
    }

    protected function isHttpRedirect(int $status): bool
    {
        return $status >= 300 && $status <= 399;
    }

    protected function urlBase(string $addr): string
    {
        $scheme = parse_url($addr, PHP_URL_SCHEME);

         
        if ($scheme === false) {
            return $addr;
        }

         
        if (empty($scheme)) {
            $addr = 'http://'.ltrim($addr, ':/');
        }

        return $addr;
    }
}
