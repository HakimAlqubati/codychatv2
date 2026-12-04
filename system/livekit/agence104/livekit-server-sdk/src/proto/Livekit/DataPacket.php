<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class DataPacket extends \Google\Protobuf\Internal\Message
{
    



    protected $kind = 0;
    




    protected $participant_identity = '';
    




    private $destination_identities;
    protected $value;

    


















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    




    public function getKind()
    {
        @trigger_error('kind is deprecated.', E_USER_DEPRECATED);
        return $this->kind;
    }

    





    public function setKind($var)
    {
        @trigger_error('kind is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkEnum($var, \Livekit\DataPacket\Kind::class);
        $this->kind = $var;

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

    





    public function getDestinationIdentities()
    {
        return $this->destination_identities;
    }

    






    public function setDestinationIdentities($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->destination_identities = $arr;

        return $this;
    }

    



    public function getUser()
    {
        return $this->readOneof(2);
    }

    public function hasUser()
    {
        return $this->hasOneof(2);
    }

    




    public function setUser($var)
    {
        GPBUtil::checkMessage($var, \Livekit\UserPacket::class);
        $this->writeOneof(2, $var);

        return $this;
    }

    




    public function getSpeaker()
    {
        @trigger_error('speaker is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(3);
    }

    public function hasSpeaker()
    {
        @trigger_error('speaker is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(3);
    }

    





    public function setSpeaker($var)
    {
        @trigger_error('speaker is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\ActiveSpeakerUpdate::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    



    public function getSipDtmf()
    {
        return $this->readOneof(6);
    }

    public function hasSipDtmf()
    {
        return $this->hasOneof(6);
    }

    




    public function setSipDtmf($var)
    {
        GPBUtil::checkMessage($var, \Livekit\SipDTMF::class);
        $this->writeOneof(6, $var);

        return $this;
    }

    



    public function getTranscription()
    {
        return $this->readOneof(7);
    }

    public function hasTranscription()
    {
        return $this->hasOneof(7);
    }

    




    public function setTranscription($var)
    {
        GPBUtil::checkMessage($var, \Livekit\Transcription::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    



    public function getMetrics()
    {
        return $this->readOneof(8);
    }

    public function hasMetrics()
    {
        return $this->hasOneof(8);
    }

    




    public function setMetrics($var)
    {
        GPBUtil::checkMessage($var, \Livekit\MetricsBatch::class);
        $this->writeOneof(8, $var);

        return $this;
    }

    



    public function getChatMessage()
    {
        return $this->readOneof(9);
    }

    public function hasChatMessage()
    {
        return $this->hasOneof(9);
    }

    




    public function setChatMessage($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ChatMessage::class);
        $this->writeOneof(9, $var);

        return $this;
    }

    


    public function getValue()
    {
        return $this->whichOneof("value");
    }

}

