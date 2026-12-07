<?php

namespace Agence104\LiveKit;

use Livekit\EgressInfo;
use Livekit\EgressClient;
use Livekit\ImageOutput;
use Livekit\StreamOutput;
use Livekit\EncodingOptions;
use Livekit\DirectFileOutput;
use Livekit\StopEgressRequest;
use Livekit\ListEgressRequest;
use Livekit\EncodedFileOutput;
use Livekit\ListEgressResponse;
use Livekit\TrackEgressRequest;
use Livekit\UpdateLayoutRequest;
use Livekit\UpdateStreamRequest;
use Livekit\SegmentedFileOutput;
use Livekit\EncodingOptionsPreset;
use Livekit\RoomCompositeEgressRequest;
use Livekit\TrackCompositeEgressRequest;
use Livekit\WebEgressRequest;

class EgressServiceClient extends BaseServiceClient {

  




  protected $rpc;

  


  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL) {
    parent::__construct($host,$apiKey, $apiSecret);

    $this->rpc = new EgressClient($this->host);
  }

  










  public function getOutputParams(
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptionsPreset|EncodingOptions $options = NULL
  ): array {
    $file = NULL;
    $fileOutputs = NULL;
    $stream = NULL;
    $streamOutputs = NULL;
    $preset = NULL;
    $advanced = NULL;
    $segments = NULL;
    $segmentOutputs = NULL;
    $imageOutputs = NULL;

    if ($output instanceof EncodedOutputs) {
      $fileOutputs = $output->getFile() ? [$output->getFile()] : NULL;
      $streamOutputs = $output->getStream() ? [$output->getStream()] : NULL;
      $segmentOutputs = $output->getSegments() ? [$output->getSegments()] : NULL;
      $imageOutputs = $output->getSegments()  ? [$output->getImage()] : NULL;
    }
    elseif ($output instanceof EncodedFileOutput && !empty($output->getFilepath())) {
      $file = $output;
      $fileOutputs = [$file];
    }
    elseif ($output instanceof SegmentedFileOutput && !empty($output->getFilenamePrefix())) {
      $segments = $output;
      $segmentOutputs = [$segments];
    }
    elseif ($output instanceof StreamOutput && !empty($output->getUrls())) {
      $streamOutputs = [$output];
    }
    elseif ($output instanceof ImageOutput) {
      $imageOutputs = [$output];
    }
    else {
      $stream = $output;
    }

    if ($options) {
      if ($options instanceof EncodingOptionsPreset) {
        $preset = $options;
      }
      else {
        $advanced = $options;
      }
    }

    return [
      $file,
      $stream,
      $segments,
      $preset,
      $advanced,
      $fileOutputs,
      $streamOutputs,
      $segmentOutputs,
      $imageOutputs,
    ];
  }

  



















  public function startRoomCompositeEgress(
    string $roomName,
    string $layout,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptionsPreset|EncodingOptions $options = NULL,
    bool $audioOnly = FALSE,
    bool $videoOnly = FALSE,
    string $customBaseUrl = ''
  ): EgressInfo {
    [
      $file,
      $stream,
      $segments,
      $preset,
      $advanced,
      $fileOutputs,
      $streamOutputs,
      $segmentOutputs,
      $imageOutputs,
    ] = $this->getOutputParams($output, $options);

     
    $data = [
      'room_name' => $roomName,
      'layout' => $layout,
      'audio_only' => $audioOnly,
      'video_only' => $videoOnly,
      'custom_base_url' => $customBaseUrl,
    ];

    $data += array_filter([
      'file_outputs' => $fileOutputs,
      'stream_outputs' => $streamOutputs,
      'segment_outputs' => $segmentOutputs,
      'image_outputs' => $imageOutputs,
    ]);

    if ($file) {
      $data['file'] = $file;
    } elseif ($segments) {
      $data['segments'] = $segments;
    } elseif ($stream) {
      $data['stream'] = $stream;
    }

    if ($preset) {
      $data['preset'] = $preset;
    }
    else {
      $data['advanced'] = $advanced;
    }

    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->StartRoomCompositeEgress(
      $this->authHeader($videoGrant),
      new RoomCompositeEgressRequest($data)
    );
  }

  

















  public function startWebEgress(
    string $url,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptionsPreset|EncodingOptions $options = NULL,
    bool $audioOnly = FALSE,
    bool $videoOnly = FALSE,
    bool $awaitStartSignal = FALSE
  ): EgressInfo {
    [
      $file,
      $stream,
      $segments,
      $preset,
      $advanced,
      $fileOutputs,
      $streamOutputs,
      $segmentOutputs,
      $imageOutputs,
    ] = $this->getOutputParams($output, $options);

     
    $data = [
      'url' => $url,
      'audio_only' => $audioOnly,
      'video_only' => $videoOnly,
      'await_start_signal' => $awaitStartSignal,
    ];

    $data += array_filter([
      'file_outputs' => $fileOutputs,
      'stream_outputs' => $streamOutputs,
      'segment_outputs' => $segmentOutputs,
      'image_outputs' => $imageOutputs,
    ]);

    if ($file) {
      $data['file'] = $file;
    } elseif ($segments) {
      $data['segments'] = $segments;
    } elseif ($stream) {
      $data['stream'] = $stream;
    }

    if ($preset) {
      $data['preset'] = $preset;
    }
    else {
      $data['advanced'] = $advanced;
    }

    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->StartWebEgress(
      $this->authHeader($videoGrant),
      new WebEgressRequest($data)
    );
  }

  
















  public function startTrackCompositeEgress(
    string $roomName,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    string $audioTrackId = '',
    string $videoTrackId = '',
    EncodingOptionsPreset|EncodingOptions $options = NULL,
  ): EgressInfo {
    [
      $file,
      $stream,
      $segments,
      $preset,
      $advanced,
      $fileOutputs,
      $streamOutputs,
      $segmentOutputs,
      $imageOutputs,
    ] = $this->getOutputParams($output, $options);

     
    $data = [
      'room_name' => $roomName,
      'audio_track_id' => $audioTrackId,
      'video_track_id' => $videoTrackId,
    ];

    $data += array_filter([
      'file_outputs' => $fileOutputs,
      'stream_outputs' => $streamOutputs,
      'segment_outputs' => $segmentOutputs,
      'image_outputs' => $imageOutputs,
    ]);

    if ($file) {
      $data['file'] = $file;
    } elseif ($segments) {
      $data['segments'] = $segments;
    } elseif ($stream) {
      $data['stream'] = $stream;
    }

    if ($preset) {
      $data['preset'] = $preset;
    }
    else {
      $data['advanced'] = $advanced;
    }

    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->StartTrackCompositeEgress(
      $this->authHeader($videoGrant),
      new TrackCompositeEgressRequest($data)
    );
  }

  












  public function startTrackEgress(
    string $roomName,
    DirectFileOutput|string $output,
    string $trackId
  ): EgressInfo {
     
    $data = [
      'room_name' => $roomName,
      'track_id' => $trackId,
    ];
    ($output instanceof DirectFileOutput && !empty($output->getFilepath()))
      ? $data['file'] = $output
      : $data['websocket_url'] = $output;

    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->StartTrackEgress(
      $this->authHeader($videoGrant),
      new TrackEgressRequest($data)
    );
  }

  









  public function updateLayout(
    string $egressId,
    string $layout
  ): EgressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->UpdateLayout(
      $this->authHeader($videoGrant),
      new UpdateLayoutRequest([
        'egress_id' => $egressId,
        'layout' => $layout,
      ])
    );
  }

  











  public function updateStream(
    string $egressId,
    array $addOutputUrls = [],
    array $removeOutputUrls = []
  ): EgressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->UpdateStream(
      $this->authHeader($videoGrant),
      new UpdateStreamRequest([
        'egress_id' => $egressId,
        'add_output_urls' => $addOutputUrls,
        'remove_output_urls' => $removeOutputUrls,
      ])
    );
  }

  











  public function listEgress(
    string $roomName = '',
    string $egressId = '',
    bool $active = FALSE
  ): ListEgressResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->ListEgress(
      $this->authHeader($videoGrant),
      new ListEgressRequest([
        'room_name' => $roomName,
        'egress_id' => $egressId,
        'active' => $active,
      ])
    );
  }

  







  public function stopEgress(string $egressId): EgressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->rpc->StopEgress(
      $this->authHeader($videoGrant),
      new StopEgressRequest([
        'egress_id' => $egressId,
      ])
    );
  }

}
