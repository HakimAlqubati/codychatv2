<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateWorkerStatus extends \Google\Protobuf\Internal\Message
{
    


    protected $status = null;
    




    protected $load = 0.0;
    


    protected $job_count = 0;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    



    public function getStatus()
    {
        return isset($this->status) ? $this->status : 0;
    }

    public function hasStatus()
    {
        return isset($this->status);
    }

    public function clearStatus()
    {
        unset($this->status);
    }

    




    public function setStatus($var)
    {
        GPBUtil::checkEnum($var, \Livekit\WorkerStatus::class);
        $this->status = $var;

        return $this;
    }

    





    public function getLoad()
    {
        return $this->load;
    }

    






    public function setLoad($var)
    {
        GPBUtil::checkFloat($var);
        $this->load = $var;

        return $this;
    }

    



    public function getJobCount()
    {
        return $this->job_count;
    }

    




    public function setJobCount($var)
    {
        GPBUtil::checkInt32($var);
        $this->job_count = $var;

        return $this;
    }

}

