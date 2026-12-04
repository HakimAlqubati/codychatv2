<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class CreateAgentDispatchRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $agent_name = '';
    


    protected $room = '';
    


    protected $metadata = '';

    










    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgentDispatch::initOnce();
        parent::__construct($data);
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

}

