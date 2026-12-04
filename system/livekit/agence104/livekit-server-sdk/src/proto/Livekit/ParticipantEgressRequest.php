<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class ParticipantEgressRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $room_name = '';
    




    protected $identity = '';
    




    protected $screen_share = false;
    


    private $file_outputs;
    


    private $stream_outputs;
    


    private $segment_outputs;
    


    private $image_outputs;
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

    





    public function getIdentity()
    {
        return $this->identity;
    }

    






    public function setIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->identity = $var;

        return $this;
    }

    





    public function getScreenShare()
    {
        return $this->screen_share;
    }

    






    public function setScreenShare($var)
    {
        GPBUtil::checkBool($var);
        $this->screen_share = $var;

        return $this;
    }

    





    public function getPreset()
    {
        return $this->readOneof(4);
    }

    public function hasPreset()
    {
        return $this->hasOneof(4);
    }

    






    public function setPreset($var)
    {
        GPBUtil::checkEnum($var, \Livekit\EncodingOptionsPreset::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    





    public function getAdvanced()
    {
        return $this->readOneof(5);
    }

    public function hasAdvanced()
    {
        return $this->hasOneof(5);
    }

    






    public function setAdvanced($var)
    {
        GPBUtil::checkMessage($var, \Livekit\EncodingOptions::class);
        $this->writeOneof(5, $var);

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

    


    public function getOptions()
    {
        return $this->whichOneof("options");
    }

}

