<?php

namespace Agence104\LiveKit;

class ClaimGrants {

  




  protected $name;

  




  protected $identity;

  




  protected $videoGrant;

  




  protected $metadata;

  




  protected $sha256;

  





  public function __construct(array $properties = []) {
    foreach ($properties as $property => $value) {
      if (property_exists($this, $property)) {
        if ($property == 'videoGrant') {
          $this->{$property} = new VideoGrant($value);
        }
        else {
          $this->{$property} = $value;
        }
      }
    }
  }

  


  public function getName(): ?string {
    return $this->name;
  }

  




  public function setName(string $name): self {
    $this->name = $name;
    return $this;
  }

  


  public function getIdentity(): ?string {
    return $this->identity;
  }

  




  public function setIdentity(string $identity): self {
    $this->identity = $identity;
    return $this;
  }

  


  public function getVideoGrant(): ?VideoGrant {
    return $this->videoGrant;
  }

  




  public function setVideoGrant(VideoGrant $videoGrant): self {
    $this->videoGrant = $videoGrant;
    return $this;
  }

  


  public function getMetadata(): ?string {
    return $this->metadata;
  }

  




  public function setMetadata(string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

  


  public function getSha256(): string {
    return $this->sha256;
  }

  




  public function setSha256(string $sha256): self {
    $this->sha256 = $sha256;
    return $this;
  }

  




  public function getData(): array {
    $data = [
      'name' => $this->name,
      'metadata' => $this->metadata,
      'sha256' => $this->sha256,
      'video' => $this->videoGrant->getData(),
    ];

    return array_filter($data);
  }

}
