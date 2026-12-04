<?php

namespace Agence104\LiveKit;

use Twirp\Context;

abstract class BaseServiceClient {

  




  protected $host;

  




  protected $apiKey;

  




  protected $apiSecret;

  











  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL) {
     
     
    $host = $host ?? getenv('LIVEKIT_URL') ?? getenv('LIVEKIT_HOST');
    $apiKey = $apiKey ?? getenv('LIVEKIT_API_KEY');
    $apiSecret = $apiSecret ?? getenv('LIVEKIT_API_SECRET');

    if (!$apiKey || !$apiSecret) {
      throw new \Exception('ApiKey and apiSecret are required.');
    }

    $this->host = $host;
    $this->apiKey = $apiKey;
    $this->apiSecret = $apiSecret;
  }

  









  protected function authHeader(VideoGrant $videoGrant): array {
    $tokenOptions = (new AccessTokenOptions())
      ->setTtl(10 * 60);  

    try {
      $accessToken = (new AccessToken($this->apiKey, $this->apiSecret))
        ->init($tokenOptions)
        ->setGrant($videoGrant);
      return Context::withHttpRequestHeaders([], [
        "Authorization" => "Bearer " . $accessToken->toJwt(),
      ]);
    }
    catch (\Exception $e) {
      return [];
    }
  }

}
