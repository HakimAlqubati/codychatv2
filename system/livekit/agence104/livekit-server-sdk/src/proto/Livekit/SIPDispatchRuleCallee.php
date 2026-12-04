<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SIPDispatchRuleCallee extends \Google\Protobuf\Internal\Message
{
    




    protected $room_prefix = '';
    




    protected $pin = '';
    




    protected $randomize = false;

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitSip::initOnce();
        parent::__construct($data);
    }

    





    public function getRoomPrefix()
    {
        return $this->room_prefix;
    }

    






    public function setRoomPrefix($var)
    {
        GPBUtil::checkString($var, True);
        $this->room_prefix = $var;

        return $this;
    }

    





    public function getPin()
    {
        return $this->pin;
    }

    






    public function setPin($var)
    {
        GPBUtil::checkString($var, True);
        $this->pin = $var;

        return $this;
    }

    





    public function getRandomize()
    {
        return $this->randomize;
    }

    






    public function setRandomize($var)
    {
        GPBUtil::checkBool($var);
        $this->randomize = $var;

        return $this;
    }

}

