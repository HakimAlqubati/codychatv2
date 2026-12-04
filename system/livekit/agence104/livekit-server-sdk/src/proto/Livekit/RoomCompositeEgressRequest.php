<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class RoomCompositeEgressRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $room_name = '';
    




    protected $layout = '';
    




    protected $audio_only = false;
    




    protected $video_only = false;
    




    protected $custom_base_url = '';
    


    private $file_outputs;
    


    private $stream_outputs;
    


    private $segment_outputs;
    


    private $image_outputs;
    protected $output;
    protected $options;

    




























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getRoomName()
    {
        return $this->room_name;
    }

    






    public function setRoomName($var)
    {
        GPBUtil::checkString($var, True);
        $this->room_name = $var;

        return $this;
    }

    





    public function getLayout()
    {
        return $this->layout;
    }

    






    public function setLayout($var)
    {
        GPBUtil::checkString($var, True);
        $this->layout = $var;

        return $this;
    }

    





    public function getAudioOnly()
    {
        return $this->audio_only;
    }

    






    public function setAudioOnly($var)
    {
        GPBUtil::checkBool($var);
        $this->audio_only = $var;

        return $this;
    }

    





    public function getVideoOnly()
    {
        return $this->video_only;
    }

    






    public function setVideoOnly($var)
    {
        GPBUtil::checkBool($var);
        $this->video_only = $var;

        return $this;
    }

    





    public function getCustomBaseUrl()
    {
        return $this->custom_base_url;
    }

    






    public function setCustomBaseUrl($var)
    {
        GPBUtil::checkString($var, True);
        $this->custom_base_url = $var;

        return $this;
    }

    




    public function getFile()
    {
        @trigger_error('file is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(6);
    }

    public function hasFile()
    {
        @trigger_error('file is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(6);
    }

    





    public function setFile($var)
    {
        @trigger_error('file is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\EncodedFileOutput::class);
        $this->writeOneof(6, $var);

        return $this;
    }

    




    public function getStream()
    {
        @trigger_error('stream is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(7);
    }

    public function hasStream()
    {
        @trigger_error('stream is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(7);
    }

    





    public function setStream($var)
    {
        @trigger_error('stream is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\StreamOutput::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    




    public function getSegments()
    {
        @trigger_error('segments is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(10);
    }

    public function hasSegments()
    {
        @trigger_error('segments is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(10);
    }

    





    public function setSegments($var)
    {
        @trigger_error('segments is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\SegmentedFileOutput::class);
        $this->writeOneof(10, $var);

        return $this;
    }

    





    public function getPreset()
    {
        return $this->readOneof(8);
    }

    public function hasPreset()
    {
        return $this->hasOneof(8);
    }

    






    public function setPreset($var)
    {
        GPBUtil::checkEnum($var, \Livekit\EncodingOptionsPreset::class);
        $this->writeOneof(8, $var);

        return $this;
    }

    





    public function getAdvanced()
    {
        return $this->readOneof(9);
    }

    public function hasAdvanced()
    {
        return $this->hasOneof(9);
    }

    






    public function setAdvanced($var)
    {
        GPBUtil::checkMessage($var, \Livekit\EncodingOptions::class);
        $this->writeOneof(9, $var);

        return $this;
    }

    



    public function getFileOutputs()
    {
        return $this->file_outputs;
    }

    




    public function setFileOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\EncodedFileOutput::class);
        $this->file_outputs = $arr;

        return $this;
    }

    



    public function getStreamOutputs()
    {
        return $this->stream_outputs;
    }

    




    public function setStreamOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\StreamOutput::class);
        $this->stream_outputs = $arr;

        return $this;
    }

    



    public function getSegmentOutputs()
    {
        return $this->segment_outputs;
    }

    




    public function setSegmentOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\SegmentedFileOutput::class);
        $this->segment_outputs = $arr;

        return $this;
    }

    



    public function getImageOutputs()
    {
        return $this->image_outputs;
    }

    




    public function setImageOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\ImageOutput::class);
        $this->image_outputs = $arr;

        return $this;
    }

    


    public function getOutput()
    {
        return $this->whichOneof("output");
    }

    


    public function getOptions()
    {
        return $this->whichOneof("options");
    }

}

