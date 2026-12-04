<?php

namespace Agence104\LiveKit;

use GPBMetadata\LivekitWebhook;
use Livekit\WebhookEvent;
use mysql_xdevapi\Exception;

class WebhookReceiver {

  




  protected $accessToken;

  









  public function __construct(?string $apiKey = NULL, ?string $apiSecret = NULL) {
    $apiKey = $apiKey ?? getenv('LIVEKIT_API_KEY');
    $apiSecret = $apiSecret ?? getenv('LIVEKIT_API_SECRET');

    if (!$apiKey || !$apiSecret) {
      throw new \Exception('ApiKey and apiSecret are required.');
    }

    $this->accessToken = new AccessToken($apiKey, $apiSecret);
  }

  
















  function receive(string $body, string $authHeader = NULL, bool $skipAuth = FALSE, bool $ignoreUnknownFields = FALSE): WebhookEvent {
     
    if (!$skipAuth) {
      if (!$authHeader) {
        throw new \Exception('Authorization header is empty');
      }

      $grants = $this->accessToken->fromJwt($authHeader);

       
      $hash = hash('sha256', $body, TRUE);
      if ($grants->getSha256() !== base64_encode($hash)) {
        throw new \Exception('Sha256 checksum of the body does not match.');
      }
    }

    $event = new WebhookEvent();
    $event->mergeFromJsonString($body, $ignoreUnknownFields);
    return $event;
  }

}
