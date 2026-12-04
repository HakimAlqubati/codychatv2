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







abstract class SIPAbstractClient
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

    


    public function CreateSIPTrunk(array $ctx, \Livekit\CreateSIPTrunkRequest $in): \Livekit\SIPTrunkInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'CreateSIPTrunk');

        $out = new \Livekit\SIPTrunkInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/CreateSIPTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/CreateSIPTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListSIPTrunk(array $ctx, \Livekit\ListSIPTrunkRequest $in): \Livekit\ListSIPTrunkResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'ListSIPTrunk');

        $out = new \Livekit\ListSIPTrunkResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/ListSIPTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/ListSIPTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function CreateSIPInboundTrunk(array $ctx, \Livekit\CreateSIPInboundTrunkRequest $in): \Livekit\SIPInboundTrunkInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'CreateSIPInboundTrunk');

        $out = new \Livekit\SIPInboundTrunkInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/CreateSIPInboundTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/CreateSIPInboundTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function CreateSIPOutboundTrunk(array $ctx, \Livekit\CreateSIPOutboundTrunkRequest $in): \Livekit\SIPOutboundTrunkInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'CreateSIPOutboundTrunk');

        $out = new \Livekit\SIPOutboundTrunkInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/CreateSIPOutboundTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/CreateSIPOutboundTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListSIPInboundTrunk(array $ctx, \Livekit\ListSIPInboundTrunkRequest $in): \Livekit\ListSIPInboundTrunkResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'ListSIPInboundTrunk');

        $out = new \Livekit\ListSIPInboundTrunkResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/ListSIPInboundTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/ListSIPInboundTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListSIPOutboundTrunk(array $ctx, \Livekit\ListSIPOutboundTrunkRequest $in): \Livekit\ListSIPOutboundTrunkResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'ListSIPOutboundTrunk');

        $out = new \Livekit\ListSIPOutboundTrunkResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/ListSIPOutboundTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/ListSIPOutboundTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function DeleteSIPTrunk(array $ctx, \Livekit\DeleteSIPTrunkRequest $in): \Livekit\SIPTrunkInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'DeleteSIPTrunk');

        $out = new \Livekit\SIPTrunkInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/DeleteSIPTrunk';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/DeleteSIPTrunk';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function CreateSIPDispatchRule(array $ctx, \Livekit\CreateSIPDispatchRuleRequest $in): \Livekit\SIPDispatchRuleInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'CreateSIPDispatchRule');

        $out = new \Livekit\SIPDispatchRuleInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/CreateSIPDispatchRule';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/CreateSIPDispatchRule';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListSIPDispatchRule(array $ctx, \Livekit\ListSIPDispatchRuleRequest $in): \Livekit\ListSIPDispatchRuleResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'ListSIPDispatchRule');

        $out = new \Livekit\ListSIPDispatchRuleResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/ListSIPDispatchRule';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/ListSIPDispatchRule';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function DeleteSIPDispatchRule(array $ctx, \Livekit\DeleteSIPDispatchRuleRequest $in): \Livekit\SIPDispatchRuleInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'DeleteSIPDispatchRule');

        $out = new \Livekit\SIPDispatchRuleInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/DeleteSIPDispatchRule';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/DeleteSIPDispatchRule';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function CreateSIPParticipant(array $ctx, \Livekit\CreateSIPParticipantRequest $in): \Livekit\SIPParticipantInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'SIP');
        $ctx = Context::withMethodName($ctx, 'CreateSIPParticipant');

        $out = new \Livekit\SIPParticipantInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.SIP/CreateSIPParticipant';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.SIP/CreateSIPParticipant';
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
