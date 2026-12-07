<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class IngressAudioOptions extends \Google\Protobuf\Internal\Message
{
    


    protected $name = '';
    


    protected $source = 0;
    protected $encoding_options;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
    }

    



    public function getName()
    {
        return $this->name;
    }

    




    public function setName($var)
    {
        GPBUtil::checkString($var, True);
        $this->name = $var;

        return $this;
    }

    



    public function getSource()
    {
        return $this->source;
    }

    




    public function setSource($var)
    {
        GPBUtil::checkEnum($var, \Livekit\TrackSource::class);
        $this->source = $var;

        return $this;
    }

    



    public function getPreset()
    {
        return $this->readOneof(3);
    }

    public function hasPreset()
    {
        return $this->hasOneof(3);
    }

    




    public function setPreset($var)
    {
        GPBUtil::checkEnum($var, \Livekit\IngressAudioEncodingPreset::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    



    public function getOptions()
    {
        return $this->readOneof(4);
    }

    public function hasOptions()
    {
        return $this->hasOneof(4);
    }

    




    public function setOptions($var)
    {
        GPBUtil::checkMessage($var, \Livekit\IngressAudioEncodingOptions::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    


    public function getEncodingOptions()
    {
        return $this->whichOneof("encoding_options");
    }

}

