<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AvailabilityResponse extends \Google\Protobuf\Internal\Message
{
    


    protected $job_id = '';
    


    protected $available = false;
    


    protected $supports_resume = false;
    


    protected $participant_name = '';
    


    protected $participant_identity = '';
    


    protected $participant_metadata = '';
    


    private $participant_attributes;

    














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

    



    public function getAvailable()
    {
        return $this->available;
    }

    




    public function setAvailable($var)
    {
        GPBUtil::checkBool($var);
        $this->available = $var;

        return $this;
    }

    



    public function getSupportsResume()
    {
        return $this->supports_resume;
    }

    




    public function setSupportsResume($var)
    {
        GPBUtil::checkBool($var);
        $this->supports_resume = $var;

        return $this;
    }

    



    public function getParticipantName()
    {
        return $this->participant_name;
    }

    




    public function setParticipantName($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_name = $var;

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

    



    public function getParticipantMetadata()
    {
        return $this->participant_metadata;
    }

    




    public function setParticipantMetadata($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_metadata = $var;

        return $this;
    }

    



    public function getParticipantAttributes()
    {
        return $this->participant_attributes;
    }

    




    public function setParticipantAttributes($var)
    {
        $arr = GPBUtil::checkMapField($var, \Google\Protobuf\Internal\GPBType::STRING, \Google\Protobuf\Internal\GPBType::STRING);
        $this->participant_attributes = $arr;

        return $this;
    }

}

