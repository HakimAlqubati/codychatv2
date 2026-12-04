<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RTPForwarderState extends \Google\Protobuf\Internal\Message
{
    


    protected $started = false;
    


    protected $reference_layer_spatial = 0;
    


    protected $pre_start_time = 0;
    


    protected $ext_first_timestamp = 0;
    


    protected $dummy_start_timestamp_offset = 0;
    


    protected $rtp_munger = null;
    protected $codec_munger;

    














    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getStarted()
    {
        return $this->started;
    }

    




    public function setStarted($var)
    {
        GPBUtil::checkBool($var);
        $this->started = $var;

        return $this;
    }

    



    public function getReferenceLayerSpatial()
    {
        return $this->reference_layer_spatial;
    }

    




    public function setReferenceLayerSpatial($var)
    {
        GPBUtil::checkInt32($var);
        $this->reference_layer_spatial = $var;

        return $this;
    }

    



    public function getPreStartTime()
    {
        return $this->pre_start_time;
    }

    




    public function setPreStartTime($var)
    {
        GPBUtil::checkInt64($var);
        $this->pre_start_time = $var;

        return $this;
    }

    



    public function getExtFirstTimestamp()
    {
        return $this->ext_first_timestamp;
    }

    




    public function setExtFirstTimestamp($var)
    {
        GPBUtil::checkUint64($var);
        $this->ext_first_timestamp = $var;

        return $this;
    }

    



    public function getDummyStartTimestampOffset()
    {
        return $this->dummy_start_timestamp_offset;
    }

    




    public function setDummyStartTimestampOffset($var)
    {
        GPBUtil::checkUint64($var);
        $this->dummy_start_timestamp_offset = $var;

        return $this;
    }

    



    public function getRtpMunger()
    {
        return $this->rtp_munger;
    }

    public function hasRtpMunger()
    {
        return isset($this->rtp_munger);
    }

    public function clearRtpMunger()
    {
        unset($this->rtp_munger);
    }

    




    public function setRtpMunger($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RTPMungerState::class);
        $this->rtp_munger = $var;

        return $this;
    }

    



    public function getVp8Munger()
    {
        return $this->readOneof(7);
    }

    public function hasVp8Munger()
    {
        return $this->hasOneof(7);
    }

    




    public function setVp8Munger($var)
    {
        GPBUtil::checkMessage($var, \Livekit\VP8MungerState::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    


    public function getCodecMunger()
    {
        return $this->whichOneof("codec_munger");
    }

}

