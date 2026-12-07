<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class ServerMessage extends \Google\Protobuf\Internal\Message
{
    protected $message;

    














    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    





    public function getRegister()
    {
        return $this->readOneof(1);
    }

    public function hasRegister()
    {
        return $this->hasOneof(1);
    }

    






    public function setRegister($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RegisterWorkerResponse::class);
        $this->writeOneof(1, $var);

        return $this;
    }

    





    public function getAvailability()
    {
        return $this->readOneof(2);
    }

    public function hasAvailability()
    {
        return $this->hasOneof(2);
    }

    






    public function setAvailability($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AvailabilityRequest::class);
        $this->writeOneof(2, $var);

        return $this;
    }

    



    public function getAssignment()
    {
        return $this->readOneof(3);
    }

    public function hasAssignment()
    {
        return $this->hasOneof(3);
    }

    




    public function setAssignment($var)
    {
        GPBUtil::checkMessage($var, \Livekit\JobAssignment::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    



    public function getTermination()
    {
        return $this->readOneof(5);
    }

    public function hasTermination()
    {
        return $this->hasOneof(5);
    }

    




    public function setTermination($var)
    {
        GPBUtil::checkMessage($var, \Livekit\JobTermination::class);
        $this->writeOneof(5, $var);

        return $this;
    }

    



    public function getPong()
    {
        return $this->readOneof(4);
    }

    public function hasPong()
    {
        return $this->hasOneof(4);
    }

    




    public function setPong($var)
    {
        GPBUtil::checkMessage($var, \Livekit\WorkerPong::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    


    public function getMessage()
    {
        return $this->whichOneof("message");
    }

}

