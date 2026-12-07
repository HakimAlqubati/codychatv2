<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class Job extends \Google\Protobuf\Internal\Message
{
    


    protected $id = '';
    


    protected $dispatch_id = '';
    


    protected $type = 0;
    


    protected $room = null;
    


    protected $participant = null;
    



    protected $namespace = '';
    


    protected $metadata = '';
    


    protected $agent_name = '';
    


    protected $state = null;

    
















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    



    public function getId()
    {
        return $this->id;
    }

    




    public function setId($var)
    {
        GPBUtil::checkString($var, True);
        $this->id = $var;

        return $this;
    }

    



    public function getDispatchId()
    {
        return $this->dispatch_id;
    }

    




    public function setDispatchId($var)
    {
        GPBUtil::checkString($var, True);
        $this->dispatch_id = $var;

        return $this;
    }

    



    public function getType()
    {
        return $this->type;
    }

    




    public function setType($var)
    {
        GPBUtil::checkEnum($var, \Livekit\JobType::class);
        $this->type = $var;

        return $this;
    }

    



    public function getRoom()
    {
        return $this->room;
    }

    public function hasRoom()
    {
        return isset($this->room);
    }

    public function clearRoom()
    {
        unset($this->room);
    }

    




    public function setRoom($var)
    {
        GPBUtil::checkMessage($var, \Livekit\Room::class);
        $this->room = $var;

        return $this;
    }

    



    public function getParticipant()
    {
        return $this->participant;
    }

    public function hasParticipant()
    {
        return isset($this->participant);
    }

    public function clearParticipant()
    {
        unset($this->participant);
    }

    




    public function setParticipant($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ParticipantInfo::class);
        $this->participant = $var;

        return $this;
    }

    




    public function getNamespace()
    {
        @trigger_error('namespace is deprecated.', E_USER_DEPRECATED);
        return $this->namespace;
    }

    





    public function setNamespace($var)
    {
        @trigger_error('namespace is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkString($var, True);
        $this->namespace = $var;

        return $this;
    }

    



    public function getMetadata()
    {
        return $this->metadata;
    }

    




    public function setMetadata($var)
    {
        GPBUtil::checkString($var, True);
        $this->metadata = $var;

        return $this;
    }

    



    public function getAgentName()
    {
        return $this->agent_name;
    }

    




    public function setAgentName($var)
    {
        GPBUtil::checkString($var, True);
        $this->agent_name = $var;

        return $this;
    }

    



    public function getState()
    {
        return $this->state;
    }

    public function hasState()
    {
        return isset($this->state);
    }

    public function clearState()
    {
        unset($this->state);
    }

    




    public function setState($var)
    {
        GPBUtil::checkMessage($var, \Livekit\JobState::class);
        $this->state = $var;

        return $this;
    }

}

