<?php

namespace Agence104\LiveKit;

use Livekit\IngressInfo;
use Livekit\IngressInput;
use Livekit\IngressClient;
use Livekit\ListIngressRequest;
use Livekit\IngressAudioOptions;
use Livekit\IngressVideoOptions;
use Livekit\ListIngressResponse;
use Livekit\UpdateIngressRequest;
use Livekit\CreateIngressRequest;
use Livekit\DeleteIngressRequest;

class IngressServiceClient extends BaseServiceClient {

  




  protected $rpc;

  


  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL) {
    parent::__construct($host,$apiKey, $apiSecret);

    $this->rpc = new IngressClient($this->host);
  }

  
























  public function createIngress(
    int $inputType,
    string $name = '',
    string $roomName = '',
    string $participantIdentity = '',
    string $participantName = '',
    IngressAudioOptions $audio = NULL,
    IngressVideoOptions $video = NULL,
    bool $bypassTranscoding = NULL,
    string $url = NULL
  ): IngressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    return $this->rpc->CreateIngress(
      $this->authHeader($videoGrant),
      new CreateIngressRequest([
        'input_type' => $inputType,
        'url' => $url,
        'name' => $name,
        'room_name' => $roomName,
        'participant_identity' => $participantIdentity,
        'participant_name' => $participantName,
        'bypass_transcoding' => $bypassTranscoding,
        'audio' => $audio,
        'video' => $video,
      ])
    );
  }

  





















  public function updateIngress(
    string $ingressId,
    string $name = '',
    string $roomName = '',
    string $participantIdentity = '',
    string $participantName = '',
    IngressAudioOptions $audio = NULL,
    IngressVideoOptions $video = NULL,
    bool $bypassTranscoding = NULL,
  ): IngressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    return $this->rpc->UpdateIngress(
      $this->authHeader($videoGrant),
      new UpdateIngressRequest([
        'ingress_id' => $ingressId,
        'name' => $name,
        'room_name' => $roomName,
        'participant_identity' => $participantIdentity,
        'participant_name' => $participantName,
        'bypass_transcoding' => $bypassTranscoding,
        'audio' => $audio,
        'video' => $video,
      ])
    );
  }

  









  public function listIngress(
    string $roomName = '',
    string $ingressId = ''
  ): ListIngressResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    return $this->rpc->ListIngress(
      $this->authHeader($videoGrant),
      new ListIngressRequest([
        'room_name' => $roomName,
        'ingress_id' => $ingressId,
      ])
    );
  }

  







  public function deleteIngress(string $ingressId): IngressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    return $this->rpc->DeleteIngress(
      $this->authHeader($videoGrant),
      new DeleteIngressRequest([
        'ingress_id' => $ingressId,
      ])
    );
  }

}
