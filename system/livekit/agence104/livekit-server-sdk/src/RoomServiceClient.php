<?php

namespace Agence104\LiveKit;

use Twirp\Context;
use Livekit\Room;
use Livekit\SendDataRequest;
use Livekit\ParticipantInfo;
use Livekit\SendDataResponse;
use Livekit\ListRoomsRequest;
use Livekit\CreateRoomRequest;
use Livekit\DeleteRoomRequest;
use Livekit\ListRoomsResponse;
use Livekit\DeleteRoomResponse;
use Livekit\MuteRoomTrackRequest;
use Livekit\ParticipantPermission;
use Livekit\MuteRoomTrackResponse;
use Livekit\RoomParticipantIdentity;
use Livekit\ListParticipantsRequest;
use Livekit\UpdateParticipantRequest;
use Livekit\ListParticipantsResponse;
use Livekit\UpdateRoomMetadataRequest;
use Livekit\RemoveParticipantResponse;
use Livekit\UpdateSubscriptionsRequest;
use Livekit\UpdateSubscriptionsResponse;

class RoomServiceClient extends BaseServiceClient {

  




  protected $rpc;

  


  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL) {
    parent::__construct($host,$apiKey, $apiSecret);

    $this->rpc = new \Livekit\RoomServiceClient($this->host);
  }

  









  public function createRoom(RoomCreateOptions $createOptions): Room {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomCreate();
    return $this->rpc->createRoom(
      $this->authHeader($videoGrant),
      new createRoomRequest($createOptions->getData())
    );
  }

  









  public function listRooms(array $roomNames = []): ListRoomsResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomList();
    return $this->rpc->ListRooms(
      $this->authHeader($videoGrant),
      new ListRoomsRequest([
        'names' => $roomNames,
      ])
    );
  }

  








  public function deleteRoom(string $roomName): DeleteRoomResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomCreate();
    return $this->rpc->DeleteRoom(
      $this->authHeader($videoGrant),
      new DeleteRoomRequest([
        'room' => $roomName,
      ])
    );
  }

  










  public function updateRoomMetadata(string $roomName, string $metadata): Room {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->UpdateRoomMetadata(
      $this->authHeader($videoGrant),
      new UpdateRoomMetadataRequest([
        'room' => $roomName,
        'metadata' => $metadata,
      ])
    );
  }

  








  public function listParticipants(string $roomName): ListParticipantsResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->ListParticipants(
      $this->authHeader($videoGrant),
      new ListParticipantsRequest([
        'room' => $roomName,
      ])
    );
  }

  











  public function getParticipant(string $roomName, string $identity): ParticipantInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->GetParticipant(
      $this->authHeader($videoGrant),
      new RoomParticipantIdentity([
        'room' => $roomName,
        'identity' => $identity,
      ])
    );
  }

  












  public function removeParticipant(string $roomName, string $identity): RemoveParticipantResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->RemoveParticipant(
      $this->authHeader($videoGrant),
      new RoomParticipantIdentity([
        'room' => $roomName,
        'identity' => $identity,
      ])
    );
  }

  















  public function mutePublishedTrack(string $roomName, string $identity, string $trackSid, bool $muted): MuteRoomTrackResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->MutePublishedTrack(
      $this->authHeader($videoGrant),
      new MuteRoomTrackRequest([
        'room' => $roomName,
        'identity' => $identity,
        'track_sid' => $trackSid,
        'muted' => $muted,
      ])
    );
  }

  














  public function updateParticipant(string $roomName, string $identity, string $metadata = NULL, ParticipantPermission $permission = NULL): ParticipantInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->UpdateParticipant(
      $this->authHeader($videoGrant),
      new UpdateParticipantRequest([
        'room' => $roomName,
        'identity' => $identity,
        'metadata' => $metadata ?? '',
        'permission' => $permission,
      ])
    );
  }

  















  public function updateSubscriptions(string $roomName, string $identity, array $trackSids, bool $subscribe): UpdateSubscriptionsResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->UpdateSubscriptions(
      $this->authHeader($videoGrant),
      new UpdateSubscriptionsRequest([
        'room' => $roomName,
        'identity' => $identity,
        'track_sids' => $trackSids,
        'subscribe' => $subscribe,
      ])
    );
  }

  














  public function sendData(string $roomName, string $data, int $kind, array $destinationSids = []): SendDataResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName($roomName);
    $videoGrant->setRoomAdmin();
    return $this->rpc->SendData(
      $this->authHeader($videoGrant),
      new SendDataRequest([
        'room' => $roomName,
        'data' => $data,
        'kind' => $kind,
        'destination_sids' => $destinationSids,
      ])
    );
  }

}
