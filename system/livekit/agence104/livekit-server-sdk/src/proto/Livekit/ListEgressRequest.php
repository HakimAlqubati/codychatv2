<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ListEgressRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $room_name = '';
    




    protected $egress_id = '';
    




    protected $active = false;

    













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

    





    public function getEgressId()
    {
        return $this->egress_id;
    }

    






    public function setEgressId($var)
    {
        GPBUtil::checkString($var, True);
        $this->egress_id = $var;

        return $this;
    }

    





    public function getActive()
    {
        return $this->active;
    }

    






    public function setActive($var)
    {
        GPBUtil::checkBool($var);
        $this->active = $var;

        return $this;
    }

}

