<?php

namespace Agence104\LiveKit;

use Livekit\EncodedFileOutput;
use Livekit\ImageOutput;
use Livekit\StreamOutput;
use Livekit\SegmentedFileOutput;

class EncodedOutputs {

  


  protected $file = NULL;

  


  protected $stream = NULL;

  


  protected $segments = NULL;

  


  protected $image = NULL;

  





  public function __construct(array $properties = []) {
    foreach ($properties as $property => $value) {
      if (property_exists($this, $property)) {
        $this->{$property} = $value;
      }
    }
  }

  




  public function setFile(EncodedFileOutput $file): self {
    $this->file = $file;
    return $this;
  }

  


  public function getFile(): ?EncodedFileOutput {
    return $this->file;
  }

  




  public function setStream(StreamOutput $stream): self {
    $this->stream = $stream;
    return $this;
  }

  


  public function getStream(): ?StreamOutput {
    return $this->stream;
  }

  




  public function setSegments(SegmentedFileOutput $segments): self {
    $this->segments = $segments;
    return $this;
  }

  


  public function getSegments(): ?SegmentedFileOutput {
    return $this->segments;
  }

  




  public function setImage(ImageOutput $image): self {
    $this->image = $image;
    return $this;
  }

  


  public function getImage(): ?ImageOutput {
    return $this->image;
  }
}