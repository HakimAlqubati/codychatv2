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







abstract class RoomServiceAbstractClient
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

    


    public function CreateRoom(array $ctx, \Livekit\CreateRoomRequest $in): \Livekit\Room
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'CreateRoom');

        $out = new \Livekit\Room();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/CreateRoom';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/CreateRoom';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListRooms(array $ctx, \Livekit\ListRoomsRequest $in): \Livekit\ListRoomsResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'ListRooms');

        $out = new \Livekit\ListRoomsResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/ListRooms';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/ListRooms';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function DeleteRoom(array $ctx, \Livekit\DeleteRoomRequest $in): \Livekit\DeleteRoomResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'DeleteRoom');

        $out = new \Livekit\DeleteRoomResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/DeleteRoom';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/DeleteRoom';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function ListParticipants(array $ctx, \Livekit\ListParticipantsRequest $in): \Livekit\ListParticipantsResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'ListParticipants');

        $out = new \Livekit\ListParticipantsResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/ListParticipants';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/ListParticipants';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function GetParticipant(array $ctx, \Livekit\RoomParticipantIdentity $in): \Livekit\ParticipantInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'GetParticipant');

        $out = new \Livekit\ParticipantInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/GetParticipant';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/GetParticipant';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function RemoveParticipant(array $ctx, \Livekit\RoomParticipantIdentity $in): \Livekit\RemoveParticipantResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'RemoveParticipant');

        $out = new \Livekit\RemoveParticipantResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/RemoveParticipant';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/RemoveParticipant';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function MutePublishedTrack(array $ctx, \Livekit\MuteRoomTrackRequest $in): \Livekit\MuteRoomTrackResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'MutePublishedTrack');

        $out = new \Livekit\MuteRoomTrackResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/MutePublishedTrack';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/MutePublishedTrack';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function UpdateParticipant(array $ctx, \Livekit\UpdateParticipantRequest $in): \Livekit\ParticipantInfo
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'UpdateParticipant');

        $out = new \Livekit\ParticipantInfo();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/UpdateParticipant';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/UpdateParticipant';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function UpdateSubscriptions(array $ctx, \Livekit\UpdateSubscriptionsRequest $in): \Livekit\UpdateSubscriptionsResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'UpdateSubscriptions');

        $out = new \Livekit\UpdateSubscriptionsResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/UpdateSubscriptions';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/UpdateSubscriptions';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function SendData(array $ctx, \Livekit\SendDataRequest $in): \Livekit\SendDataResponse
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'SendData');

        $out = new \Livekit\SendDataResponse();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/SendData';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/SendData';
        }

        $this->doRequest($ctx, $url, $in, $out);

        return $out;
    }

    


    public function UpdateRoomMetadata(array $ctx, \Livekit\UpdateRoomMetadataRequest $in): \Livekit\Room
    {
        $ctx = Context::withPackageName($ctx, 'livekit');
        $ctx = Context::withServiceName($ctx, 'RoomService');
        $ctx = Context::withMethodName($ctx, 'UpdateRoomMetadata');

        $out = new \Livekit\Room();

        $url = $this->addr;
        if (empty($this->prefix)) {
            $url = $url.'/livekit.RoomService/UpdateRoomMetadata';
        } else {
            $url = $url.'/'.$this->prefix.'/livekit.RoomService/UpdateRoomMetadata';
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
