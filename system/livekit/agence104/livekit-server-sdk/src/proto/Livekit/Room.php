<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class Room extends \Google\Protobuf\Internal\Message
{
    


    protected $sid = '';
    


    protected $name = '';
    


    protected $empty_timeout = 0;
    


    protected $departure_timeout = 0;
    


    protected $max_participants = 0;
    


    protected $creation_time = 0;
    


    protected $turn_password = '';
    


    private $enabled_codecs;
    


    protected $metadata = '';
    


    protected $num_participants = 0;
    


    protected $num_publishers = 0;
    


    protected $active_recording = false;
    


    protected $version = null;

    




















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getSid()
    {
        return $this->sid;
    }

    




    public function setSid($var)
    {
        GPBUtil::checkString($var, True);
        $this->sid = $var;

        return $this;
    }

    



    public function getName()
    {
        return $this->name;
    }

    




    public function setName($var)
    {
        GPBUtil::checkString($var, True);
        $this->name = $var;

        return $this;
    }

    



    public function getEmptyTimeout()
    {
        return $this->empty_timeout;
    }

    




    public function setEmptyTimeout($var)
    {
        GPBUtil::checkUint32($var);
        $this->empty_timeout = $var;

        return $this;
    }

    



    public function getDepartureTimeout()
    {
        return $this->departure_timeout;
    }

    




    public function setDepartureTimeout($var)
    {
        GPBUtil::checkUint32($var);
        $this->departure_timeout = $var;

        return $this;
    }

    



    public function getMaxParticipants()
    {
        return $this->max_participants;
    }

    




    public function setMaxParticipants($var)
    {
        GPBUtil::checkUint32($var);
        $this->max_participants = $var;

        return $this;
    }

    



    public function getCreationTime()
    {
        return $this->creation_time;
    }

    




    public function setCreationTime($var)
    {
        GPBUtil::checkInt64($var);
        $this->creation_time = $var;

        return $this;
    }

    



    public function getTurnPassword()
    {
        return $this->turn_password;
    }

    




    public function setTurnPassword($var)
    {
        GPBUtil::checkString($var, True);
        $this->turn_password = $var;

        return $this;
    }

    



    public function getEnabledCodecs()
    {
        return $this->enabled_codecs;
    }

    




    public function setEnabledCodecs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\Codec::class);
        $this->enabled_codecs = $arr;

        return $this;
    }

    



    public function getMetadata()
    {
        return $this->metadata;
    }

    




    public function setMetadata($var)
    {
        GPBUtil::checkString($var, True);
        $this->metadata = $var;

        return $this;
    }

    



    public function getNumParticipants()
    {
        return $this->num_participants;
    }

    




    public function setNumParticipants($var)
    {
        GPBUtil::checkUint32($var);
        $this->num_participants = $var;

        return $this;
    }

    



    public function getNumPublishers()
    {
        return $this->num_publishers;
    }

    




    public function setNumPublishers($var)
    {
        GPBUtil::checkUint32($var);
        $this->num_publishers = $var;

        return $this;
    }

    



    public function getActiveRecording()
    {
        return $this->active_recording;
    }

    




    public function setActiveRecording($var)
    {
        GPBUtil::checkBool($var);
        $this->active_recording = $var;

        return $this;
    }

    



    public function getVersion()
    {
        return $this->version;
    }

    public function hasVersion()
    {
        return isset($this->version);
    }

    public function clearVersion()
    {
        unset($this->version);
    }

    




    public function setVersion($var)
    {
        GPBUtil::checkMessage($var, \Livekit\TimedVersion::class);
        $this->version = $var;

        return $this;
    }

}

