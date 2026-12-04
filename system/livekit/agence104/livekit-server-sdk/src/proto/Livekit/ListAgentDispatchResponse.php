<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ListAgentDispatchResponse extends \Google\Protobuf\Internal\Message
{
    


    private $agent_dispatches;

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgentDispatch::initOnce();
        parent::__construct($data);
    }

    



    public function getAgentDispatches()
    {
        return $this->agent_dispatches;
    }

    




    public function setAgentDispatches($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\AgentDispatch::class);
        $this->agent_dispatches = $arr;

        return $this;
    }

}

