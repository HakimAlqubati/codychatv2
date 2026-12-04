<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RoomParticipantIdentity extends \Google\Protobuf\Internal\Message
{
    




    protected $room = '';
    




    protected $identity = '';

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitRoom::initOnce();
        parent::__construct($data);
    }

    





    public function getRoom()
    {
        return $this->room;
    }

    






    public function setRoom($var)
    {
        GPBUtil::checkString($var, True);
        $this->room = $var;

        return $this;
    }

    





    public function getIdentity()
    {
        return $this->identity;
    }

    






    public function setIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->identity = $var;

        return $this;
    }

}

