<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class IngressState extends \Google\Protobuf\Internal\Message
{
    


    protected $status = 0;
    




    protected $error = '';
    


    protected $video = null;
    


    protected $audio = null;
    




    protected $room_id = '';
    


    protected $started_at = 0;
    


    protected $ended_at = 0;
    


    protected $updated_at = 0;
    


    protected $resource_id = '';
    


    private $tracks;

    



















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
    }

    



    public function getStatus()
    {
        return $this->status;
    }

    




    public function setStatus($var)
    {
        GPBUtil::checkEnum($var, \Livekit\IngressState\Status::class);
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

    



    public function getVideo()
    {
        return $this->video;
    }

    public function hasVideo()
    {
        return isset($this->video);
    }

    public function clearVideo()
    {
        unset($this->video);
    }

    




    public function setVideo($var)
    {
        GPBUtil::checkMessage($var, \Livekit\InputVideoState::class);
        $this->video = $var;

        return $this;
    }

    



    public function getAudio()
    {
        return $this->audio;
    }

    public function hasAudio()
    {
        return isset($this->audio);
    }

    public function clearAudio()
    {
        unset($this->audio);
    }

    




    public function setAudio($var)
    {
        GPBUtil::checkMessage($var, \Livekit\InputAudioState::class);
        $this->audio = $var;

        return $this;
    }

    





    public function getRoomId()
    {
        return $this->room_id;
    }

    






    public function setRoomId($var)
    {
        GPBUtil::checkString($var, True);
        $this->room_id = $var;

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

    



    public function getUpdatedAt()
    {
        return $this->updated_at;
    }

    




    public function setUpdatedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->updated_at = $var;

        return $this;
    }

    



    public function getResourceId()
    {
        return $this->resource_id;
    }

    




    public function setResourceId($var)
    {
        GPBUtil::checkString($var, True);
        $this->resource_id = $var;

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

}

