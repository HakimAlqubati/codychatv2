<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class TimeSeriesMetric extends \Google\Protobuf\Internal\Message
{
    





    protected $label = 0;
    


    protected $participant_identity = 0;
    


    protected $track_sid = 0;
    




    protected $start_timestamp = 0;
    


    protected $end_timestamp = 0;
    




    private $samples;

    

















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitMetrics::initOnce();
        parent::__construct($data);
    }

    






    public function getLabel()
    {
        return $this->label;
    }

    







    public function setLabel($var)
    {
        GPBUtil::checkUint32($var);
        $this->label = $var;

        return $this;
    }

    



    public function getParticipantIdentity()
    {
        return $this->participant_identity;
    }

    




    public function setParticipantIdentity($var)
    {
        GPBUtil::checkUint32($var);
        $this->participant_identity = $var;

        return $this;
    }

    



    public function getTrackSid()
    {
        return $this->track_sid;
    }

    




    public function setTrackSid($var)
    {
        GPBUtil::checkUint32($var);
        $this->track_sid = $var;

        return $this;
    }

    





    public function getStartTimestamp()
    {
        return $this->start_timestamp;
    }

    






    public function setStartTimestamp($var)
    {
        GPBUtil::checkInt64($var);
        $this->start_timestamp = $var;

        return $this;
    }

    



    public function getEndTimestamp()
    {
        return $this->end_timestamp;
    }

    




    public function setEndTimestamp($var)
    {
        GPBUtil::checkInt64($var);
        $this->end_timestamp = $var;

        return $this;
    }

    





    public function getSamples()
    {
        return $this->samples;
    }

    






    public function setSamples($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\MetricSample::class);
        $this->samples = $arr;

        return $this;
    }

}

