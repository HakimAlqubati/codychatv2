<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RoomEgress extends \Google\Protobuf\Internal\Message
{
    


    protected $room = null;
    


    protected $participant = null;
    


    protected $tracks = null;

    










    public function __construct($data = NULL) {
        \GPBMetadata\LivekitRoom::initOnce();
        parent::__construct($data);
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
        GPBUtil::checkMessage($var, \Livekit\RoomCompositeEgressRequest::class);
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
        GPBUtil::checkMessage($var, \Livekit\AutoParticipantEgress::class);
        $this->participant = $var;

        return $this;
    }

    



    public function getTracks()
    {
        return $this->tracks;
    }

    public function hasTracks()
    {
        return isset($this->tracks);
    }

    public function clearTracks()
    {
        unset($this->tracks);
    }

    




    public function setTracks($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AutoTrackEgress::class);
        $this->tracks = $var;

        return $this;
    }

}

