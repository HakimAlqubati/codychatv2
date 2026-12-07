<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AgentDispatchState extends \Google\Protobuf\Internal\Message
{
    





    private $jobs;
    


    protected $created_at = 0;
    


    protected $deleted_at = 0;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgentDispatch::initOnce();
        parent::__construct($data);
    }

    






    public function getJobs()
    {
        return $this->jobs;
    }

    







    public function setJobs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\Job::class);
        $this->jobs = $arr;

        return $this;
    }

    



    public function getCreatedAt()
    {
        return $this->created_at;
    }

    




    public function setCreatedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->created_at = $var;

        return $this;
    }

    



    public function getDeletedAt()
    {
        return $this->deleted_at;
    }

    




    public function setDeletedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->deleted_at = $var;

        return $this;
    }

}

