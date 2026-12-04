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







abstract class EgressAbstractClient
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

    


    public function StartRoomCompositeEgress(array $ctx, \Livekit\RoomCompositeEgressRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'StartRoomCompositeEgress');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/StartRoomCompositeEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/StartRoomCompositeEgress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function StartWebEgress(array $ctx, \Livekit\WebEgressRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'StartWebEgress');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/StartWebEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/StartWebEgress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function StartParticipantEgress(array $ctx, \Livekit\ParticipantEgressRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'StartParticipantEgress');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/StartParticipantEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/StartParticipantEgress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function StartTrackCompositeEgress(array $ctx, \Livekit\TrackCompositeEgressRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'StartTrackCompositeEgress');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/StartTrackCompositeEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/StartTrackCompositeEgress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function StartTrackEgress(array $ctx, \Livekit\TrackEgressRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'StartTrackEgress');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/StartTrackEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/StartTrackEgress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function UpdateLayout(array $ctx, \Livekit\UpdateLayoutRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'UpdateLayout');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/UpdateLayout';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/UpdateLayout';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function UpdateStream(array $ctx, \Livekit\UpdateStreamRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'UpdateStream');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/UpdateStream';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/UpdateStream';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListEgress(array $ctx, \Livekit\ListEgressRequest $in): \Livekit\ListEgressResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'ListEgress');

        $out = new \Livekit\ListEgressResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/ListEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/ListEgress';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function StopEgress(array $ctx, \Livekit\StopEgressRequest $in): \Livekit\EgressInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'Egress');
        $ctx = Context::withMethodName($ctx, 'StopEgress');

        $out = new \Livekit\EgressInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.Egress/StopEgress';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.Egress/StopEgress';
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
