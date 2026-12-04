<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UserPacket extends \Google\Protobuf\Internal\Message
{
    





    protected $participant_sid = '';
    



    protected $participant_identity = '';
    




    protected $payload = '';
    





    private $destination_sids;
    





    private $destination_identities;
    




    protected $topic = null;
    




    protected $id = null;
    




    protected $start_time = null;
    


    protected $end_time = null;

    























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    






    public function getParticipantSid()
    {
        @trigger_error('participant_sid is deprecated.', E_USER_DEPRECATED);
        return $this->participant_sid;
    }

    







    public function setParticipantSid($var)
    {
        @trigger_error('participant_sid is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkString($var, True);
        $this->participant_sid = $var;

        return $this;
    }

    




    public function getParticipantIdentity()
    {
        @trigger_error('participant_identity is deprecated.', E_USER_DEPRECATED);
        return $this->participant_identity;
    }

    





    public function setParticipantIdentity($var)
    {
        @trigger_error('participant_identity is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkString($var, True);
        $this->participant_identity = $var;

        return $this;
    }

    





    public function getPayload()
    {
        return $this->payload;
    }

    






    public function setPayload($var)
    {
        GPBUtil::checkString($var, False);
        $this->payload = $var;

        return $this;
    }

    






    public function getDestinationSids()
    {
        @trigger_error('destination_sids is deprecated.', E_USER_DEPRECATED);
        return $this->destination_sids;
    }

    







    public function setDestinationSids($var)
    {
        @trigger_error('destination_sids is deprecated.', E_USER_DEPRECATED);
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->destination_sids = $arr;

        return $this;
    }

    






    public function getDestinationIdentities()
    {
        @trigger_error('destination_identities is deprecated.', E_USER_DEPRECATED);
        return $this->destination_identities;
    }

    







    public function setDestinationIdentities($var)
    {
        @trigger_error('destination_identities is deprecated.', E_USER_DEPRECATED);
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->destination_identities = $arr;

        return $this;
    }

    





    public function getTopic()
    {
        return isset($this->topic) ? $this->topic : '';
    }

    public function hasTopic()
    {
        return isset($this->topic);
    }

    public function clearTopic()
    {
        unset($this->topic);
    }

    






    public function setTopic($var)
    {
        GPBUtil::checkString($var, True);
        $this->topic = $var;

        return $this;
    }

    





    public function getId()
    {
        return isset($this->id) ? $this->id : '';
    }

    public function hasId()
    {
        return isset($this->id);
    }

    public function clearId()
    {
        unset($this->id);
    }

    






    public function setId($var)
    {
        GPBUtil::checkString($var, True);
        $this->id = $var;

        return $this;
    }

    





    public function getStartTime()
    {
        return isset($this->start_time) ? $this->start_time : 0;
    }

    public function hasStartTime()
    {
        return isset($this->start_time);
    }

    public function clearStartTime()
    {
        unset($this->start_time);
    }

    






    public function setStartTime($var)
    {
        GPBUtil::checkUint64($var);
        $this->start_time = $var;

        return $this;
    }

    



    public function getEndTime()
    {
        return isset($this->end_time) ? $this->end_time : 0;
    }

    public function hasEndTime()
    {
        return isset($this->end_time);
    }

    public function clearEndTime()
    {
        unset($this->end_time);
    }

    




    public function setEndTime($var)
    {
        GPBUtil::checkUint64($var);
        $this->end_time = $var;

        return $this;
    }

}

