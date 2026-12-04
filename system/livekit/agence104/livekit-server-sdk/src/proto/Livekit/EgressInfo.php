<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class EgressInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $egress_id = '';
    


    protected $room_id = '';
    


    protected $room_name = '';
    


    protected $status = 0;
    


    protected $started_at = 0;
    


    protected $ended_at = 0;
    


    protected $updated_at = 0;
    


    protected $details = '';
    


    protected $error = '';
    


    protected $error_code = 0;
    


    private $stream_results;
    


    private $file_results;
    


    private $segment_results;
    


    private $image_results;
    protected $request;
    protected $result;

    





























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getEgressId()
    {
        return $this->egress_id;
    }

    




    public function setEgressId($var)
    {
        GPBUtil::checkString($var, True);
        $this->egress_id = $var;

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

    



    public function getStatus()
    {
        return $this->status;
    }

    




    public function setStatus($var)
    {
        GPBUtil::checkEnum($var, \Livekit\EgressStatus::class);
        $this->status = $var;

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

    



    public function getDetails()
    {
        return $this->details;
    }

    




    public function setDetails($var)
    {
        GPBUtil::checkString($var, True);
        $this->details = $var;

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

    



    public function getErrorCode()
    {
        return $this->error_code;
    }

    




    public function setErrorCode($var)
    {
        GPBUtil::checkInt32($var);
        $this->error_code = $var;

        return $this;
    }

    



    public function getRoomComposite()
    {
        return $this->readOneof(4);
    }

    public function hasRoomComposite()
    {
        return $this->hasOneof(4);
    }

    




    public function setRoomComposite($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RoomCompositeEgressRequest::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    



    public function getWeb()
    {
        return $this->readOneof(14);
    }

    public function hasWeb()
    {
        return $this->hasOneof(14);
    }

    




    public function setWeb($var)
    {
        GPBUtil::checkMessage($var, \Livekit\WebEgressRequest::class);
        $this->writeOneof(14, $var);

        return $this;
    }

    



    public function getParticipant()
    {
        return $this->readOneof(19);
    }

    public function hasParticipant()
    {
        return $this->hasOneof(19);
    }

    




    public function setParticipant($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ParticipantEgressRequest::class);
        $this->writeOneof(19, $var);

        return $this;
    }

    



    public function getTrackComposite()
    {
        return $this->readOneof(5);
    }

    public function hasTrackComposite()
    {
        return $this->hasOneof(5);
    }

    




    public function setTrackComposite($var)
    {
        GPBUtil::checkMessage($var, \Livekit\TrackCompositeEgressRequest::class);
        $this->writeOneof(5, $var);

        return $this;
    }

    



    public function getTrack()
    {
        return $this->readOneof(6);
    }

    public function hasTrack()
    {
        return $this->hasOneof(6);
    }

    




    public function setTrack($var)
    {
        GPBUtil::checkMessage($var, \Livekit\TrackEgressRequest::class);
        $this->writeOneof(6, $var);

        return $this;
    }

    




    public function getStream()
    {
        @trigger_error('stream is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(7);
    }

    public function hasStream()
    {
        @trigger_error('stream is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(7);
    }

    





    public function setStream($var)
    {
        @trigger_error('stream is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\StreamInfoList::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    




    public function getFile()
    {
        @trigger_error('file is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(8);
    }

    public function hasFile()
    {
        @trigger_error('file is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(8);
    }

    





    public function setFile($var)
    {
        @trigger_error('file is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\FileInfo::class);
        $this->writeOneof(8, $var);

        return $this;
    }

    




    public function getSegments()
    {
        @trigger_error('segments is deprecated.', E_USER_DEPRECATED);
        return $this->readOneof(12);
    }

    public function hasSegments()
    {
        @trigger_error('segments is deprecated.', E_USER_DEPRECATED);
        return $this->hasOneof(12);
    }

    





    public function setSegments($var)
    {
        @trigger_error('segments is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkMessage($var, \Livekit\SegmentsInfo::class);
        $this->writeOneof(12, $var);

        return $this;
    }

    



    public function getStreamResults()
    {
        return $this->stream_results;
    }

    




    public function setStreamResults($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\StreamInfo::class);
        $this->stream_results = $arr;

        return $this;
    }

    



    public function getFileResults()
    {
        return $this->file_results;
    }

    




    public function setFileResults($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\FileInfo::class);
        $this->file_results = $arr;

        return $this;
    }

    



    public function getSegmentResults()
    {
        return $this->segment_results;
    }

    




    public function setSegmentResults($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\SegmentsInfo::class);
        $this->segment_results = $arr;

        return $this;
    }

    



    public function getImageResults()
    {
        return $this->image_results;
    }

    




    public function setImageResults($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\ImagesInfo::class);
        $this->image_results = $arr;

        return $this;
    }

    


    public function getRequest()
    {
        return $this->whichOneof("request");
    }

    


    public function getResult()
    {
        return $this->whichOneof("result");
    }

}

