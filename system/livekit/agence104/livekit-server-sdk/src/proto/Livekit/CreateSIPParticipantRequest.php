<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;







class CreateSIPParticipantRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $sip_trunk_id = '';
    




    protected $sip_call_to = '';
    




    protected $room_name = '';
    




    protected $participant_identity = '';
    




    protected $participant_name = '';
    




    protected $participant_metadata = '';
    




    private $participant_attributes;
    





    protected $dtmf = '';
    




    protected $play_ringtone = false;
    





    protected $hide_phone_number = false;

    





























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitSip::initOnce();
        parent::__construct($data);
    }

    





    public function getSipTrunkId()
    {
        return $this->sip_trunk_id;
    }

    






    public function setSipTrunkId($var)
    {
        GPBUtil::checkString($var, True);
        $this->sip_trunk_id = $var;

        return $this;
    }

    





    public function getSipCallTo()
    {
        return $this->sip_call_to;
    }

    






    public function setSipCallTo($var)
    {
        GPBUtil::checkString($var, True);
        $this->sip_call_to = $var;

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

    





    public function getParticipantName()
    {
        return $this->participant_name;
    }

    






    public function setParticipantName($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_name = $var;

        return $this;
    }

    





    public function getParticipantMetadata()
    {
        return $this->participant_metadata;
    }

    






    public function setParticipantMetadata($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_metadata = $var;

        return $this;
    }

    





    public function getParticipantAttributes()
    {
        return $this->participant_attributes;
    }

    






    public function setParticipantAttributes($var)
    {
        $arr = GPBUtil::checkMapField($var, \Google\Protobuf\Internal\GPBType::STRING, \Google\Protobuf\Internal\GPBType::STRING);
        $this->participant_attributes = $arr;

        return $this;
    }

    






    public function getDtmf()
    {
        return $this->dtmf;
    }

    







    public function setDtmf($var)
    {
        GPBUtil::checkString($var, True);
        $this->dtmf = $var;

        return $this;
    }

    





    public function getPlayRingtone()
    {
        return $this->play_ringtone;
    }

    






    public function setPlayRingtone($var)
    {
        GPBUtil::checkBool($var);
        $this->play_ringtone = $var;

        return $this;
    }

    






    public function getHidePhoneNumber()
    {
        return $this->hide_phone_number;
    }

    







    public function setHidePhoneNumber($var)
    {
        GPBUtil::checkBool($var);
        $this->hide_phone_number = $var;

        return $this;
    }

}

