<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ListIngressRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $room_name = '';
    




    protected $ingress_id = '';

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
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

    





    public function getIngressId()
    {
        return $this->ingress_id;
    }

    






    public function setIngressId($var)
    {
        GPBUtil::checkString($var, True);
        $this->ingress_id = $var;

        return $this;
    }

}

