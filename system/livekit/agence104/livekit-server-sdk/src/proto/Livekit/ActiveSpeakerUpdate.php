<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ActiveSpeakerUpdate extends \Google\Protobuf\Internal\Message
{
    


    private $speakers;

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getSpeakers()
    {
        return $this->speakers;
    }

    




    public function setSpeakers($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\SpeakerInfo::class);
        $this->speakers = $arr;

        return $this;
    }

}

