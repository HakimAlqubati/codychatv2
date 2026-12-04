<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AgentDispatch extends \Google\Protobuf\Internal\Message
{
    


    protected $id = '';
    


    protected $agent_name = '';
    


    protected $room = '';
    


    protected $metadata = '';
    


    protected $state = null;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgentDispatch::initOnce();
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
        GPBUtil::checkMessage($var, \Livekit\AgentDispatchState::class);
        $this->state = $var;

        return $this;
    }

}

