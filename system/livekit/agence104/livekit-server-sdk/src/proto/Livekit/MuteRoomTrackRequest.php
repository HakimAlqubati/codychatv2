<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class MuteRoomTrackRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $room = '';
    


    protected $identity = '';
    




    protected $track_sid = '';
    




    protected $muted = false;

    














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

    





    public function getTrackSid()
    {
        return $this->track_sid;
    }

    






    public function setTrackSid($var)
    {
        GPBUtil::checkString($var, True);
        $this->track_sid = $var;

        return $this;
    }

    





    public function getMuted()
    {
        return $this->muted;
    }

    






    public function setMuted($var)
    {
        GPBUtil::checkBool($var);
        $this->muted = $var;

        return $this;
    }

}

