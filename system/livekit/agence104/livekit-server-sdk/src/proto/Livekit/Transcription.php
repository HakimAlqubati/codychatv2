<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class Transcription extends \Google\Protobuf\Internal\Message
{
    




    protected $transcribed_participant_identity = '';
    


    protected $track_id = '';
    


    private $segments;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    





    public function getTranscribedParticipantIdentity()
    {
        return $this->transcribed_participant_identity;
    }

    






    public function setTranscribedParticipantIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->transcribed_participant_identity = $var;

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

    



    public function getSegments()
    {
        return $this->segments;
    }

    




    public function setSegments($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\TranscriptionSegment::class);
        $this->segments = $arr;

        return $this;
    }

}

