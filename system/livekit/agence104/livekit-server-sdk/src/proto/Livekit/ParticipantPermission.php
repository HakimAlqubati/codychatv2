<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ParticipantPermission extends \Google\Protobuf\Internal\Message
{
    




    protected $can_subscribe = false;
    




    protected $can_publish = false;
    




    protected $can_publish_data = false;
    




    private $can_publish_sources;
    




    protected $hidden = false;
    






    protected $recorder = false;
    




    protected $can_update_metadata = false;
    






    protected $agent = false;
    




    protected $can_subscribe_metrics = false;

    



























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    





    public function getCanSubscribe()
    {
        return $this->can_subscribe;
    }

    






    public function setCanSubscribe($var)
    {
        GPBUtil::checkBool($var);
        $this->can_subscribe = $var;

        return $this;
    }

    





    public function getCanPublish()
    {
        return $this->can_publish;
    }

    






    public function setCanPublish($var)
    {
        GPBUtil::checkBool($var);
        $this->can_publish = $var;

        return $this;
    }

    





    public function getCanPublishData()
    {
        return $this->can_publish_data;
    }

    






    public function setCanPublishData($var)
    {
        GPBUtil::checkBool($var);
        $this->can_publish_data = $var;

        return $this;
    }

    





    public function getCanPublishSources()
    {
        return $this->can_publish_sources;
    }

    






    public function setCanPublishSources($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::ENUM, \Livekit\TrackSource::class);
        $this->can_publish_sources = $arr;

        return $this;
    }

    





    public function getHidden()
    {
        return $this->hidden;
    }

    






    public function setHidden($var)
    {
        GPBUtil::checkBool($var);
        $this->hidden = $var;

        return $this;
    }

    







    public function getRecorder()
    {
        @trigger_error('recorder is deprecated.', E_USER_DEPRECATED);
        return $this->recorder;
    }

    








    public function setRecorder($var)
    {
        @trigger_error('recorder is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkBool($var);
        $this->recorder = $var;

        return $this;
    }

    





    public function getCanUpdateMetadata()
    {
        return $this->can_update_metadata;
    }

    






    public function setCanUpdateMetadata($var)
    {
        GPBUtil::checkBool($var);
        $this->can_update_metadata = $var;

        return $this;
    }

    







    public function getAgent()
    {
        @trigger_error('agent is deprecated.', E_USER_DEPRECATED);
        return $this->agent;
    }

    








    public function setAgent($var)
    {
        @trigger_error('agent is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkBool($var);
        $this->agent = $var;

        return $this;
    }

    





    public function getCanSubscribeMetrics()
    {
        return $this->can_subscribe_metrics;
    }

    






    public function setCanSubscribeMetrics($var)
    {
        GPBUtil::checkBool($var);
        $this->can_subscribe_metrics = $var;

        return $this;
    }

}

