<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ParticipantTracks extends \Google\Protobuf\Internal\Message
{
    




    protected $participant_sid = '';
    


    private $track_sids;

    










    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    





    public function getParticipantSid()
    {
        return $this->participant_sid;
    }

    






    public function setParticipantSid($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_sid = $var;

        return $this;
    }

    



    public function getTrackSids()
    {
        return $this->track_sids;
    }

    




    public function setTrackSids($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->track_sids = $arr;

        return $this;
    }

}

