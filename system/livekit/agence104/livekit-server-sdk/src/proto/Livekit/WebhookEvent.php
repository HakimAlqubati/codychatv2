<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class WebhookEvent extends \Google\Protobuf\Internal\Message
{
    






    protected $event = '';
    


    protected $room = null;
    




    protected $participant = null;
    




    protected $egress_info = null;
    




    protected $ingress_info = null;
    




    protected $track = null;
    




    protected $id = '';
    




    protected $created_at = 0;
    


    protected $num_dropped = 0;

    

























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitWebhook::initOnce();
        parent::__construct($data);
    }

    







    public function getEvent()
    {
        return $this->event;
    }

    








    public function setEvent($var)
    {
        GPBUtil::checkString($var, True);
        $this->event = $var;

        return $this;
    }

    



    public function getRoom()
    {
        return $this->room;
    }

    public function hasRoom()
    {
        return isset($this->room);
    }

    public function clearRoom()
    {
        unset($this->room);
    }

    




    public function setRoom($var)
    {
        GPBUtil::checkMessage($var, \Livekit\Room::class);
        $this->room = $var;

        return $this;
    }

    





    public function getParticipant()
    {
        return $this->participant;
    }

    public function hasParticipant()
    {
        return isset($this->participant);
    }

    public function clearParticipant()
    {
        unset($this->participant);
    }

    






    public function setParticipant($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ParticipantInfo::class);
        $this->participant = $var;

        return $this;
    }

    





    public function getEgressInfo()
    {
        return $this->egress_info;
    }

    public function hasEgressInfo()
    {
        return isset($this->egress_info);
    }

    public function clearEgressInfo()
    {
        unset($this->egress_info);
    }

    






    public function setEgressInfo($var)
    {
        GPBUtil::checkMessage($var, \Livekit\EgressInfo::class);
        $this->egress_info = $var;

        return $this;
    }

    





    public function getIngressInfo()
    {
        return $this->ingress_info;
    }

    public function hasIngressInfo()
    {
        return isset($this->ingress_info);
    }

    public function clearIngressInfo()
    {
        unset($this->ingress_info);
    }

    






    public function setIngressInfo($var)
    {
        GPBUtil::checkMessage($var, \Livekit\IngressInfo::class);
        $this->ingress_info = $var;

        return $this;
    }

    





    public function getTrack()
    {
        return $this->track;
    }

    public function hasTrack()
    {
        return isset($this->track);
    }

    public function clearTrack()
    {
        unset($this->track);
    }

    






    public function setTrack($var)
    {
        GPBUtil::checkMessage($var, \Livekit\TrackInfo::class);
        $this->track = $var;

        return $this;
    }

    





    public function getId()
    {
        return $this->id;
    }

    






    public function setId($var)
    {
        GPBUtil::checkString($var, True);
        $this->id = $var;

        return $this;
    }

    





    public function getCreatedAt()
    {
        return $this->created_at;
    }

    






    public function setCreatedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->created_at = $var;

        return $this;
    }

    



    public function getNumDropped()
    {
        return $this->num_dropped;
    }

    




    public function setNumDropped($var)
    {
        GPBUtil::checkInt32($var);
        $this->num_dropped = $var;

        return $this;
    }

}

