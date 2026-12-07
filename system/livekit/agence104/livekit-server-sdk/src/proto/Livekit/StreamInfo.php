<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class StreamInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $url = '';
    


    protected $started_at = 0;
    


    protected $ended_at = 0;
    


    protected $duration = 0;
    


    protected $status = 0;
    


    protected $error = '';

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getUrl()
    {
        return $this->url;
    }

    




    public function setUrl($var)
    {
        GPBUtil::checkString($var, True);
        $this->url = $var;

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

    



    public function getDuration()
    {
        return $this->duration;
    }

    




    public function setDuration($var)
    {
        GPBUtil::checkInt64($var);
        $this->duration = $var;

        return $this;
    }

    



    public function getStatus()
    {
        return $this->status;
    }

    




    public function setStatus($var)
    {
        GPBUtil::checkEnum($var, \Livekit\StreamInfo\Status::class);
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

