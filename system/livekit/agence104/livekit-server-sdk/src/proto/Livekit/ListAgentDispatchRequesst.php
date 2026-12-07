<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ListAgentDispatchRequesst extends \Google\Protobuf\Internal\Message
{
    




    protected $dispatch_id = '';
    




    protected $room = '';

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgentDispatch::initOnce();
        parent::__construct($data);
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

}

