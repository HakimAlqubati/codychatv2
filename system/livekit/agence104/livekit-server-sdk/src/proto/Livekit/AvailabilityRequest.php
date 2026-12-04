<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AvailabilityRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $job = null;
    





    protected $resuming = false;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    



    public function getJob()
    {
        return $this->job;
    }

    public function hasJob()
    {
        return isset($this->job);
    }

    public function clearJob()
    {
        unset($this->job);
    }

    




    public function setJob($var)
    {
        GPBUtil::checkMessage($var, \Livekit\Job::class);
        $this->job = $var;

        return $this;
    }

    






    public function getResuming()
    {
        return $this->resuming;
    }

    







    public function setResuming($var)
    {
        GPBUtil::checkBool($var);
        $this->resuming = $var;

        return $this;
    }

}

