<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class IngressAudioEncodingOptions extends \Google\Protobuf\Internal\Message
{
    




    protected $audio_codec = 0;
    


    protected $bitrate = 0;
    


    protected $disable_dtx = false;
    


    protected $channels = 0;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
    }

    





    public function getAudioCodec()
    {
        return $this->audio_codec;
    }

    






    public function setAudioCodec($var)
    {
        GPBUtil::checkEnum($var, \Livekit\AudioCodec::class);
        $this->audio_codec = $var;

        return $this;
    }

    



    public function getBitrate()
    {
        return $this->bitrate;
    }

    




    public function setBitrate($var)
    {
        GPBUtil::checkUint32($var);
        $this->bitrate = $var;

        return $this;
    }

    



    public function getDisableDtx()
    {
        return $this->disable_dtx;
    }

    




    public function setDisableDtx($var)
    {
        GPBUtil::checkBool($var);
        $this->disable_dtx = $var;

        return $this;
    }

    



    public function getChannels()
    {
        return $this->channels;
    }

    




    public function setChannels($var)
    {
        GPBUtil::checkUint32($var);
        $this->channels = $var;

        return $this;
    }

}

