<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class WorkerPong extends \Google\Protobuf\Internal\Message
{
    


    protected $last_timestamp = 0;
    


    protected $timestamp = 0;

    









    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    



    public function getLastTimestamp()
    {
        return $this->last_timestamp;
    }

    




    public function setLastTimestamp($var)
    {
        GPBUtil::checkInt64($var);
        $this->last_timestamp = $var;

        return $this;
    }

    



    public function getTimestamp()
    {
        return $this->timestamp;
    }

    




    public function setTimestamp($var)
    {
        GPBUtil::checkInt64($var);
        $this->timestamp = $var;

        return $this;
    }

}

