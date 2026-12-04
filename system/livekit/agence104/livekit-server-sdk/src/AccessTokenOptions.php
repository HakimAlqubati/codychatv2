<?php

namespace Agence104\LiveKit;

class AccessTokenOptions {

  




  protected $ttl = 4 * 60 * 60;

  




  protected $name;

  




  protected $identity;

  




  protected $metadata;

  





  public function __construct(array $properties = []) {
    foreach ($properties as $property => $value) {
      if (property_exists($this, $property)) {
        $this->{$property} = $value;
      }
    }
  }

  


  public function getTtl(): int {
    return $this->ttl;
  }

  




  public function setTtl(int $ttl): self {
    $this->ttl = $ttl;
    return $this;
  }

  


  public function getName(): ?string {
    return $this->name;
  }

  




  public function setName(?string $name): self {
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

  


  public function getMetadata(): ?string {
    return $this->metadata;
  }

  




  public function setMetadata(?string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

}
