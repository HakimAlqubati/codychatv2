<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SIPParticipantInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $participant_id = '';
    


    protected $participant_identity = '';
    


    protected $room_name = '';
    


    protected $sip_call_id = '';

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitSip::initOnce();
        parent::__construct($data);
    }

    



    public function getParticipantId()
    {
        return $this->participant_id;
    }

    




    public function setParticipantId($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_id = $var;

        return $this;
    }

    



    public function getParticipantIdentity()
    {
        return $this->participant_identity;
    }

    




    public function setParticipantIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_identity = $var;

        return $this;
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

    



    public function getSipCallId()
    {
        return $this->sip_call_id;
    }

    




    public function setSipCallId($var)
    {
        GPBUtil::checkString($var, True);
        $this->sip_call_id = $var;

        return $this;
    }

}

