<?php

namespace Agence104\LiveKit;

class VideoGrant {

  




  protected $roomCreate = NULL;

  




  protected $roomJoin = NULL;

  




  protected $roomList = NULL;

  




  protected $roomRecord = NULL;

  




  protected $roomAdmin = NULL;

  




  protected $room;

  




  protected $ingressAdmin = NULL;

  





  protected $canPublish = NULL;

  




  protected $canSubscribe = NULL;

  




  protected $canPublishData = NULL;

  





  protected $canPublishSources = NULL;

  




  protected $canUpdateOwnMetadata = NULL;

  




  protected $hidden = NULL;

  





  protected $recorder = NULL;

  





  public function __construct(array $properties = []) {
    foreach ($properties as $property => $value) {
      if (property_exists($this, $property)) {
        $this->{$property} = $value;
      }
    }
  }

  


  public function isRoomCreate(): bool | null {
    return $this->roomCreate;
  }

  




  public function setRoomCreate(bool $roomCreate = TRUE): self {
    $this->roomCreate = $roomCreate;
    return $this;
  }

  


  public function isRoomJoin(): bool | null {
    return $this->roomJoin;
  }

  




  public function setRoomJoin(bool $roomJoin = TRUE): self {
    $this->roomJoin = $roomJoin;
    return $this;
  }

  


  public function isRoomList(): bool | null {
    return $this->roomList;
  }

  




  public function setRoomList(bool $roomList = TRUE): self {
    $this->roomList = $roomList;
    return $this;
  }

  


  public function isRoomRecord(): bool | null {
    return $this->roomRecord;
  }

  




  public function setRoomRecord(bool $roomRecord = TRUE): self {
    $this->roomRecord = $roomRecord;
    return $this;
  }

  


  public function isRoomAdmin(): bool | null {
    return $this->roomAdmin;
  }

  




  public function setRoomAdmin(bool $roomAdmin = TRUE): self {
    $this->roomAdmin = $roomAdmin;
    return $this;
  }

  


  public function getRoom(): string {
    return $this->room;
  }

  




  public function setRoomName(string $roomName): self {
    $this->room = $roomName;
    return $this;
  }

  


  public function isIngressAdmin(): bool | null {
    return $this->ingressAdmin;
  }

  




  public function setIngressAdmin(bool $ingressAdmin = TRUE): self {
    $this->ingressAdmin = $ingressAdmin;
    return $this;
  }

  


  public function isCanPublish(): bool | null {
    return $this->canPublish;
  }

  




  public function setCanPublish(bool $canPublish = TRUE): self {
    $this->canPublish = $canPublish;
    return $this;
  }

  


  public function isCanSubscribe(): bool | null {
    return $this->canSubscribe;
  }

  




  public function setCanSubscribe(bool $canSubscribe = TRUE): self {
    $this->canSubscribe = $canSubscribe;
    return $this;
  }

  


  public function isCanPublishData(): bool | null {
    return $this->canPublishData;
  }

  




  public function setCanPublishData(bool $canPublishData = TRUE): self {
    $this->canPublishData = $canPublishData;
    return $this;
  }

  




  public function setCanPublishSources(array $canPublishSources = []): self {
    $this->canPublishSources = $canPublishSources;
    return $this;
  }

  


  public function getCanPublishSources(): array | null {
    return $this->canPublishSources;
  }

  


  public function isCanUpdateOwnMetadata(): bool | null {
    return $this->canUpdateOwnMetadata;
  }

  




  public function setCanUpdateOwnMetadata(bool $canUpdateOwnMetadata = TRUE): self {
    $this->canUpdateOwnMetadata = $canUpdateOwnMetadata;
    return $this;
  }

  


  public function isHidden(): bool | null {
    return $this->hidden;
  }

  




  public function setHidden(bool $hidden = TRUE): self {
    $this->hidden = $hidden;
    return $this;
  }

  


  public function isRecorder(): bool | null {
    return $this->recorder;
  }

  




  public function setRecorder(bool $recorder = TRUE): self {
    $this->recorder = $recorder;
    return $this;
  }

  




  public function getData(): array {
    return array_filter(
      get_object_vars($this),
      function ($v) { return !is_null($v); }
    );
  }

}
