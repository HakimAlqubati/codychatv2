<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class InputAudioState extends \Google\Protobuf\Internal\Message
{
    


    protected $mime_type = '';
    


    protected $average_bitrate = 0;
    


    protected $channels = 0;
    


    protected $sample_rate = 0;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
    }

    



    public function getMimeType()
    {
        return $this->mime_type;
    }

    




    public function setMimeType($var)
    {
        GPBUtil::checkString($var, True);
        $this->mime_type = $var;

        return $this;
    }

    



    public function getAverageBitrate()
    {
        return $this->average_bitrate;
    }

    




    public function setAverageBitrate($var)
    {
        GPBUtil::checkUint32($var);
        $this->average_bitrate = $var;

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

    



    public function getSampleRate()
    {
        return $this->sample_rate;
    }

    




    public function setSampleRate($var)
    {
        GPBUtil::checkUint32($var);
        $this->sample_rate = $var;

        return $this;
    }

}

