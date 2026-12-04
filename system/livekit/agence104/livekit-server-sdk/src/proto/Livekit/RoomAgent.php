<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RoomAgent extends \Google\Protobuf\Internal\Message
{
    


    private $dispatches;

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitRoom::initOnce();
        parent::__construct($data);
    }

    



    public function getDispatches()
    {
        return $this->dispatches;
    }

    




    public function setDispatches($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\RoomAgentDispatch::class);
        $this->dispatches = $arr;

        return $this;
    }

}

