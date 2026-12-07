<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class MigrateJobRequest extends \Google\Protobuf\Internal\Message
{
    




    private $job_ids;

    









    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    





    public function getJobIds()
    {
        return $this->job_ids;
    }

    






    public function setJobIds($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->job_ids = $arr;

        return $this;
    }

}

