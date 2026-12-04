<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class CreateRoomRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $name = '';
    




    protected $config_name = '';
    




    protected $empty_timeout = 0;
    




    protected $departure_timeout = 0;
    




    protected $max_participants = 0;
    




    protected $node_id = '';
    




    protected $metadata = '';
    




    protected $egress = null;
    




    protected $agent = null;
    




    protected $min_playout_delay = 0;
    


    protected $max_playout_delay = 0;
    





    protected $sync_streams = false;
    




    protected $replay_enabled = false;

    

































    public function __construct($data = NULL) {
        \GPBMetadata\LivekitRoom::initOnce();
        parent::__construct($data);
    }

    





    public function getName()
    {
        return $this->name;
    }

    






    public function setName($var)
    {
        GPBUtil::checkString($var, True);
        $this->name = $var;

        return $this;
    }

    





    public function getConfigName()
    {
        return $this->config_name;
    }

    






    public function setConfigName($var)
    {
        GPBUtil::checkString($var, True);
        $this->config_name = $var;

        return $this;
    }

    





    public function getEmptyTimeout()
    {
        return $this->empty_timeout;
    }

    






    public function setEmptyTimeout($var)
    {
        GPBUtil::checkUint32($var);
        $this->empty_timeout = $var;

        return $this;
    }

    





    public function getDepartureTimeout()
    {
        return $this->departure_timeout;
    }

    






    public function setDepartureTimeout($var)
    {
        GPBUtil::checkUint32($var);
        $this->departure_timeout = $var;

        return $this;
    }

    





    public function getMaxParticipants()
    {
        return $this->max_participants;
    }

    






    public function setMaxParticipants($var)
    {
        GPBUtil::checkUint32($var);
        $this->max_participants = $var;

        return $this;
    }

    





    public function getNodeId()
    {
        return $this->node_id;
    }

    






    public function setNodeId($var)
    {
        GPBUtil::checkString($var, True);
        $this->node_id = $var;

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

    





    public function getEgress()
    {
        return $this->egress;
    }

    public function hasEgress()
    {
        return isset($this->egress);
    }

    public function clearEgress()
    {
        unset($this->egress);
    }

    






    public function setEgress($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RoomEgress::class);
        $this->egress = $var;

        return $this;
    }

    





    public function getAgent()
    {
        return $this->agent;
    }

    public function hasAgent()
    {
        return isset($this->agent);
    }

    public function clearAgent()
    {
        unset($this->agent);
    }

    






    public function setAgent($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RoomAgent::class);
        $this->agent = $var;

        return $this;
    }

    





    public function getMinPlayoutDelay()
    {
        return $this->min_playout_delay;
    }

    






    public function setMinPlayoutDelay($var)
    {
        GPBUtil::checkUint32($var);
        $this->min_playout_delay = $var;

        return $this;
    }

    



    public function getMaxPlayoutDelay()
    {
        return $this->max_playout_delay;
    }

    




    public function setMaxPlayoutDelay($var)
    {
        GPBUtil::checkUint32($var);
        $this->max_playout_delay = $var;

        return $this;
    }

    






    public function getSyncStreams()
    {
        return $this->sync_streams;
    }

    







    public function setSyncStreams($var)
    {
        GPBUtil::checkBool($var);
        $this->sync_streams = $var;

        return $this;
    }

    





    public function getReplayEnabled()
    {
        return $this->replay_enabled;
    }

    






    public function setReplayEnabled($var)
    {
        GPBUtil::checkBool($var);
        $this->replay_enabled = $var;

        return $this;
    }

}

