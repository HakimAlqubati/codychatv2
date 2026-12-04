<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class FileInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $filename = '';
    


    protected $started_at = 0;
    


    protected $ended_at = 0;
    


    protected $duration = 0;
    


    protected $size = 0;
    


    protected $location = '';

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getFilename()
    {
        return $this->filename;
    }

    




    public function setFilename($var)
    {
        GPBUtil::checkString($var, True);
        $this->filename = $var;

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

    



    public function getSize()
    {
        return $this->size;
    }

    




    public function setSize($var)
    {
        GPBUtil::checkInt64($var);
        $this->size = $var;

        return $this;
    }

    



    public function getLocation()
    {
        return $this->location;
    }

    




    public function setLocation($var)
    {
        GPBUtil::checkString($var, True);
        $this->location = $var;

        return $this;
    }

}

