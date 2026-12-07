<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateJobStatus extends \Google\Protobuf\Internal\Message
{
    


    protected $job_id = '';
    




    protected $status = 0;
    




    protected $error = '';

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    



    public function getJobId()
    {
        return $this->job_id;
    }

    




    public function setJobId($var)
    {
        GPBUtil::checkString($var, True);
        $this->job_id = $var;

        return $this;
    }

    





    public function getStatus()
    {
        return $this->status;
    }

    






    public function setStatus($var)
    {
        GPBUtil::checkEnum($var, \Livekit\JobStatus::class);
        $this->status = $var;

        return $this;
    }

    





    public function getError()
    {
        return $this->error;
    }

    






    public function setError($var)
    {
        GPBUtil::checkString($var, True);
        $this->error = $var;

        return $this;
    }

}

