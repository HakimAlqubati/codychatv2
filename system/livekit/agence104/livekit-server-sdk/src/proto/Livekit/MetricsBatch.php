<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class MetricsBatch extends \Google\Protobuf\Internal\Message
{
    







    private $str_data;
    


    private $time_series;
    


    private $events;

    














    public function __construct($data = NULL) {
        \GPBMetadata\LivekitMetrics::initOnce();
        parent::__construct($data);
    }

    








    public function getStrData()
    {
        return $this->str_data;
    }

    









    public function setStrData($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->str_data = $arr;

        return $this;
    }

    



    public function getTimeSeries()
    {
        return $this->time_series;
    }

    




    public function setTimeSeries($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\TimeSeriesMetric::class);
        $this->time_series = $arr;

        return $this;
    }

    



    public function getEvents()
    {
        return $this->events;
    }

    




    public function setEvents($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\EventMetric::class);
        $this->events = $arr;

        return $this;
    }

}

