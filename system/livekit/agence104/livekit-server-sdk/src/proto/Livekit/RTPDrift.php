<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RTPDrift extends \Google\Protobuf\Internal\Message
{
    


    protected $start_time = null;
    


    protected $end_time = null;
    


    protected $duration = 0.0;
    


    protected $start_timestamp = 0;
    


    protected $end_timestamp = 0;
    


    protected $rtp_clock_ticks = 0;
    


    protected $drift_samples = 0;
    


    protected $drift_ms = 0.0;
    


    protected $clock_rate = 0.0;

    
















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getStartTime()
    {
        return $this->start_time;
    }

    public function hasStartTime()
    {
        return isset($this->start_time);
    }

    public function clearStartTime()
    {
        unset($this->start_time);
    }

    




    public function setStartTime($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->start_time = $var;

        return $this;
    }

    



    public function getEndTime()
    {
        return $this->end_time;
    }

    public function hasEndTime()
    {
        return isset($this->end_time);
    }

    public function clearEndTime()
    {
        unset($this->end_time);
    }

    




    public function setEndTime($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->end_time = $var;

        return $this;
    }

    



    public function getDuration()
    {
        return $this->duration;
    }

    




    public function setDuration($var)
    {
        GPBUtil::checkDouble($var);
        $this->duration = $var;

        return $this;
    }

    



    public function getStartTimestamp()
    {
        return $this->start_timestamp;
    }

    




    public function setStartTimestamp($var)
    {
        GPBUtil::checkUint64($var);
        $this->start_timestamp = $var;

        return $this;
    }

    



    public function getEndTimestamp()
    {
        return $this->end_timestamp;
    }

    




    public function setEndTimestamp($var)
    {
        GPBUtil::checkUint64($var);
        $this->end_timestamp = $var;

        return $this;
    }

    



    public function getRtpClockTicks()
    {
        return $this->rtp_clock_ticks;
    }

    




    public function setRtpClockTicks($var)
    {
        GPBUtil::checkUint64($var);
        $this->rtp_clock_ticks = $var;

        return $this;
    }

    



    public function getDriftSamples()
    {
        return $this->drift_samples;
    }

    




    public function setDriftSamples($var)
    {
        GPBUtil::checkInt64($var);
        $this->drift_samples = $var;

        return $this;
    }

    



    public function getDriftMs()
    {
        return $this->drift_ms;
    }

    




    public function setDriftMs($var)
    {
        GPBUtil::checkDouble($var);
        $this->drift_ms = $var;

        return $this;
    }

    



    public function getClockRate()
    {
        return $this->clock_rate;
    }

    




    public function setClockRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->clock_rate = $var;

        return $this;
    }

}

