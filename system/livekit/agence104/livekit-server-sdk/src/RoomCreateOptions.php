<?php

namespace Agence104\LiveKit;

use \Livekit\RoomEgress;

class RoomCreateOptions {

  




  protected $name;

  




  protected $empty_timeout;

  




  protected $max_participants;

  




  protected $node_id;

  




  protected $metadata;

  




  protected $egress;

  




  protected $min_playout_delay;

  




  protected $max_playout_delay;

  






  protected $sync_streams;

  





  public function __construct(array $properties = []) {
    foreach ($properties as $property => $value) {
      if (property_exists($this, $property)) {
        $this->{$property} = $value;
      }
    }
  }

  


  public function getName(): ?string {
    return $this->name;
  }

  




  public function setName(?string $name): self {
    $this->name = $name;
    return $this;
  }

  


  public function getEmptyTimeout(): ?int {
    return $this->empty_timeout;
  }

  




  public function setEmptyTimeout(?int $emptyTimeout): self {
    $this->empty_timeout = $emptyTimeout;
    return $this;
  }

  


  public function getMaxParticipants(): ?int {
    return $this->max_participants;
  }

  




  public function setMaxParticipants(?int $maxParticipants): self {
    $this->max_participants = $maxParticipants;
    return $this;
  }

  


  public function getNodeId(): ?string {
    return $this->node_id;
  }

  




  public function setNodeId(?string $nodeId): self {
    $this->node_id = $nodeId;
    return $this;
  }

  


  public function getMetadata(): ?string {
    return $this->metadata;
  }

  




  public function setMetadata(?string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

  


  public function getEgress(): ?RoomEgress {
    return $this->egress;
  }

  




  public function setEgress(?RoomEgress $egress): self {
    $this->egress = $egress;
    return $this;
  }

  


  public function getMinPlayoutDelay(): ?int {
    return $this->min_playout_delay;
  }

  




  public function setMinPlayoutDelay(?int $minPlayoutDelay): self {
    $this->min_playout_delay = $minPlayoutDelay;
    return $this;
  }

  


  public function getMaxPlayoutDelay(): ?int {
    return $this->max_playout_delay;
  }

  




  public function setMaxPlayoutDelay(?int $maxPlayoutDelay): self {
    $this->max_playout_delay = $maxPlayoutDelay;
    return $this;
  }

  


  public function getSyncStream(): ?bool {
    return $this->sync_streams;
  }

  




  public function setSyncStream(?bool $syncStream): self {
    $this->sync_streams = $syncStream;
    return $this;
  }

  




  public function getData(): array {
    return array_filter(get_object_vars($this));
  }

}
