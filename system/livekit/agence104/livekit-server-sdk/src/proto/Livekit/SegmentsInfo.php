<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SegmentsInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $playlist_name = '';
    


    protected $live_playlist_name = '';
    


    protected $duration = 0;
    


    protected $size = 0;
    


    protected $playlist_location = '';
    


    protected $live_playlist_location = '';
    


    protected $segment_count = 0;
    


    protected $started_at = 0;
    


    protected $ended_at = 0;

    
















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getPlaylistName()
    {
        return $this->playlist_name;
    }

    




    public function setPlaylistName($var)
    {
        GPBUtil::checkString($var, True);
        $this->playlist_name = $var;

        return $this;
    }

    



    public function getLivePlaylistName()
    {
        return $this->live_playlist_name;
    }

    




    public function setLivePlaylistName($var)
    {
        GPBUtil::checkString($var, True);
        $this->live_playlist_name = $var;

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

    



    public function getPlaylistLocation()
    {
        return $this->playlist_location;
    }

    




    public function setPlaylistLocation($var)
    {
        GPBUtil::checkString($var, True);
        $this->playlist_location = $var;

        return $this;
    }

    



    public function getLivePlaylistLocation()
    {
        return $this->live_playlist_location;
    }

    




    public function setLivePlaylistLocation($var)
    {
        GPBUtil::checkString($var, True);
        $this->live_playlist_location = $var;

        return $this;
    }

    



    public function getSegmentCount()
    {
        return $this->segment_count;
    }

    




    public function setSegmentCount($var)
    {
        GPBUtil::checkInt64($var);
        $this->segment_count = $var;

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

}

