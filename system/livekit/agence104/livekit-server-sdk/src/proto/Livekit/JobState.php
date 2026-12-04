<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class JobState extends \Google\Protobuf\Internal\Message
{
    


    protected $status = 0;
    


    protected $error = '';
    


    protected $started_at = 0;
    


    protected $ended_at = 0;
    


    protected $updated_at = 0;
    


    protected $participant_identity = '';

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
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

    



    public function getStartedAt()
    {
        return $this->started_at;
    }

    




    public function setStartedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->started_at = $var;

        return $this;
    }

    



    public function getEndedAt()
    {
        return $this->ended_at;
    }

    




    public function setEndedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->ended_at = $var;

        return $this;
    }

    



    public function getUpdatedAt()
    {
        return $this->updated_at;
    }

    




    public function setUpdatedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->updated_at = $var;

        return $this;
    }

    



    public function getParticipantIdentity()
    {
        return $this->participant_identity;
    }

    




    public function setParticipantIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_identity = $var;

        return $this;
    }

}

