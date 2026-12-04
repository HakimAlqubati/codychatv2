<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class WorkerMessage extends \Google\Protobuf\Internal\Message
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
        GPBUtil::checkMessage($var, \Livekit\RegisterWorkerRequest::class);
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
        GPBUtil::checkMessage($var, \Livekit\AvailabilityResponse::class);
        $this->writeOneof(2, $var);

        return $this;
    }

    





    public function getUpdateWorker()
    {
        return $this->readOneof(3);
    }

    public function hasUpdateWorker()
    {
        return $this->hasOneof(3);
    }

    






    public function setUpdateWorker($var)
    {
        GPBUtil::checkMessage($var, \Livekit\UpdateWorkerStatus::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    





    public function getUpdateJob()
    {
        return $this->readOneof(4);
    }

    public function hasUpdateJob()
    {
        return $this->hasOneof(4);
    }

    






    public function setUpdateJob($var)
    {
        GPBUtil::checkMessage($var, \Livekit\UpdateJobStatus::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    



    public function getPing()
    {
        return $this->readOneof(5);
    }

    public function hasPing()
    {
        return $this->hasOneof(5);
    }

    




    public function setPing($var)
    {
        GPBUtil::checkMessage($var, \Livekit\WorkerPing::class);
        $this->writeOneof(5, $var);

        return $this;
    }

    



    public function getSimulateJob()
    {
        return $this->readOneof(6);
    }

    public function hasSimulateJob()
    {
        return $this->hasOneof(6);
    }

    




    public function setSimulateJob($var)
    {
        GPBUtil::checkMessage($var, \Livekit\SimulateJobRequest::class);
        $this->writeOneof(6, $var);

        return $this;
    }

    



    public function getMigrateJob()
    {
        return $this->readOneof(7);
    }

    public function hasMigrateJob()
    {
        return $this->hasOneof(7);
    }

    




    public function setMigrateJob($var)
    {
        GPBUtil::checkMessage($var, \Livekit\MigrateJobRequest::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    


    public function getMessage()
    {
        return $this->whichOneof("message");
    }

}

