<?php

namespace Agence104\LiveKit;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AccessToken {

  




  protected $apiKey;

  




  protected $apiSecret;

  




  protected $grants;

  




  protected $identity;

  




  protected $ttl;

  









  public function __construct(?string $apiKey = NULL, ?string $apiSecret = NULL) {
    $apiKey = $apiKey ?? getenv('LIVEKIT_API_KEY');
    $apiSecret = $apiSecret ?? getenv('LIVEKIT_API_SECRET');

    if (!$apiKey || !$apiSecret) {
      throw new \Exception('ApiKey and apiSecret are required.');
    }

    $this->apiKey = $apiKey;
    $this->apiSecret = $apiSecret;
  }

  







  public function init(AccessTokenOptions $options): self{
    $this->grants = new ClaimGrants([
      'identity' => $options->getIdentity(),
    ]);
    $this->identity = $options->getIdentity();
    $this->ttl = $options->getTtl();

    if ($metadata = $options->getMetadata()) {
      $this->grants->setMetadata($metadata);
    }

    if ($name = $options->getName()) {
      $this->grants->setName($name);
    }

    return $this;
  }

  






  function setGrant(VideoGrant $videoGrant): self {
    $this->grants->setVideoGrant($videoGrant);
    return $this;
  }

  







  function setMetadata(string $metadata): self {
    $this->grants->setMetaData($metadata);
    return $this;
  }

  


  function getSha256(): string {
    return $this->grants->getSha256();
  }

  




  function setSha256(string $sha256): self {
    $this->grants->setSha256($sha256);
    return $this;
  }

  







  function toJwt(): string {
    $payload = [];

    if ($this->identity) {
      $payload += [
        "sub" => $this->identity,
        "jti" => $this->identity,
      ];
    }
    elseif ($this->grants->getVideoGrant()->isRoomJoin()) {
      throw new \Exception('Identity is required to join but has not set.');
    }

    $jwt_timestamp = time();
    $payload += [
      "exp" => $jwt_timestamp + $this->ttl,
      "nbf" => $jwt_timestamp,
      "iat" => $jwt_timestamp,
      "iss" => $this->apiKey,
    ];
    $payload += $this->grants->getData();

    return JWT::encode($payload, $this->apiSecret, 'HS256');
  }

  










  function fromJwt(string $token): ClaimGrants {
    $decoded_token = JWT::decode($token, new Key($this->apiSecret, 'HS256'));

    if (!$decoded_token) {
      throw new \Exception('Invalid token.');
    }

    if ($decoded_token->iss != $this->apiKey) {
      throw new \Exception('Invalid issuer.');
    }

    if (isset($decoded_token->video)) {
      $decoded_token->videoGrant = (array) $decoded_token->video;
      unset($decoded_token->video);
    }

     
    if (isset($decoded_token->sub)) {
      $decoded_token->identity = $decoded_token->sub;
    }

    return new ClaimGrants((array) $decoded_token);
  }

}
