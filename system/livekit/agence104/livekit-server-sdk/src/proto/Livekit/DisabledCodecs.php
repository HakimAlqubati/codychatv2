<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class DisabledCodecs extends \Google\Protobuf\Internal\Message
{
    




    private $codecs;
    




    private $publish;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    





    public function getCodecs()
    {
        return $this->codecs;
    }

    






    public function setCodecs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\Codec::class);
        $this->codecs = $arr;

        return $this;
    }

    





    public function getPublish()
    {
        return $this->publish;
    }

    






    public function setPublish($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\Codec::class);
        $this->publish = $arr;

        return $this;
    }

}

