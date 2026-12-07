<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ListRoomsResponse extends \Google\Protobuf\Internal\Message
{
    


    private $rooms;

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitRoom::initOnce();
        parent::__construct($data);
    }

    



    public function getRooms()
    {
        return $this->rooms;
    }

    




    public function setRooms($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\Room::class);
        $this->rooms = $arr;

        return $this;
    }

}

