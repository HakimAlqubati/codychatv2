<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class StreamInfoList extends \Google\Protobuf\Internal\Message
{
    


    private $info;

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getInfo()
    {
        return $this->info;
    }

    




    public function setInfo($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\StreamInfo::class);
        $this->info = $arr;

        return $this;
    }

}

