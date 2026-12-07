<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ParticipantInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $sid = '';
    


    protected $identity = '';
    


    protected $state = 0;
    


    private $tracks;
    


    protected $metadata = '';
    




    protected $joined_at = 0;
    


    protected $name = '';
    


    protected $version = 0;
    


    protected $permission = null;
    


    protected $region = '';
    





    protected $is_publisher = false;
    


    protected $kind = 0;
    


    private $attributes;
    


    protected $disconnect_reason = 0;

    
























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

    



    public function getIdentity()
    {
        return $this->identity;
    }

    




    public function setIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->identity = $var;

        return $this;
    }

    



    public function getState()
    {
        return $this->state;
    }

    




    public function setState($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ParticipantInfo\State::class);
        $this->state = $var;

        return $this;
    }

    



    public function getTracks()
    {
        return $this->tracks;
    }

    




    public function setTracks($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\TrackInfo::class);
        $this->tracks = $arr;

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

    





    public function getJoinedAt()
    {
        return $this->joined_at;
    }

    






    public function setJoinedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->joined_at = $var;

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

    



    public function getVersion()
    {
        return $this->version;
    }

    




    public function setVersion($var)
    {
        GPBUtil::checkUint32($var);
        $this->version = $var;

        return $this;
    }

    



    public function getPermission()
    {
        return $this->permission;
    }

    public function hasPermission()
    {
        return isset($this->permission);
    }

    public function clearPermission()
    {
        unset($this->permission);
    }

    




    public function setPermission($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ParticipantPermission::class);
        $this->permission = $var;

        return $this;
    }

    



    public function getRegion()
    {
        return $this->region;
    }

    




    public function setRegion($var)
    {
        GPBUtil::checkString($var, True);
        $this->region = $var;

        return $this;
    }

    






    public function getIsPublisher()
    {
        return $this->is_publisher;
    }

    







    public function setIsPublisher($var)
    {
        GPBUtil::checkBool($var);
        $this->is_publisher = $var;

        return $this;
    }

    



    public function getKind()
    {
        return $this->kind;
    }

    




    public function setKind($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ParticipantInfo\Kind::class);
        $this->kind = $var;

        return $this;
    }

    



    public function getAttributes()
    {
        return $this->attributes;
    }

    




    public function setAttributes($var)
    {
        $arr = GPBUtil::checkMapField($var, \Google\Protobuf\Internal\GPBType::STRING, \Google\Protobuf\Internal\GPBType::STRING);
        $this->attributes = $arr;

        return $this;
    }

    



    public function getDisconnectReason()
    {
        return $this->disconnect_reason;
    }

    




    public function setDisconnectReason($var)
    {
        GPBUtil::checkEnum($var, \Livekit\DisconnectReason::class);
        $this->disconnect_reason = $var;

        return $this;
    }

}

