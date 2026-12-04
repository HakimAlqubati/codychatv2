<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class TrackEgressRequest extends \Google\Protobuf\Internal\Message
{
    




    protected $room_name = '';
    




    protected $track_id = '';
    protected $output;

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getRoomName()
    {
        return $this->room_name;
    }

    






    public function setRoomName($var)
    {
        GPBUtil::checkString($var, True);
        $this->room_name = $var;

        return $this;
    }

    





    public function getTrackId()
    {
        return $this->track_id;
    }

    






    public function setTrackId($var)
    {
        GPBUtil::checkString($var, True);
        $this->track_id = $var;

        return $this;
    }

    



    public function getFile()
    {
        return $this->readOneof(3);
    }

    public function hasFile()
    {
        return $this->hasOneof(3);
    }

    




    public function setFile($var)
    {
        GPBUtil::checkMessage($var, \Livekit\DirectFileOutput::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    



    public function getWebsocketUrl()
    {
        return $this->readOneof(4);
    }

    public function hasWebsocketUrl()
    {
        return $this->hasOneof(4);
    }

    




    public function setWebsocketUrl($var)
    {
        GPBUtil::checkString($var, True);
        $this->writeOneof(4, $var);

        return $this;
    }

    


    public function getOutput()
    {
        return $this->whichOneof("output");
    }

}

