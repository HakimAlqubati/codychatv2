<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateIngressRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $ingress_id = '';
    


    protected $name = '';
    


    protected $room_name = '';
    


    protected $participant_identity = '';
    


    protected $participant_name = '';
    


    protected $participant_metadata = '';
    



    protected $bypass_transcoding = null;
    


    protected $enable_transcoding = null;
    


    protected $audio = null;
    


    protected $video = null;

    

















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
    }

    



    public function getIngressId()
    {
        return $this->ingress_id;
    }

    




    public function setIngressId($var)
    {
        GPBUtil::checkString($var, True);
        $this->ingress_id = $var;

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

    



    public function getParticipantIdentity()
    {
        return $this->participant_identity;
    }

    




    public function setParticipantIdentity($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_identity = $var;

        return $this;
    }

    



    public function getParticipantName()
    {
        return $this->participant_name;
    }

    




    public function setParticipantName($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_name = $var;

        return $this;
    }

    



    public function getParticipantMetadata()
    {
        return $this->participant_metadata;
    }

    




    public function setParticipantMetadata($var)
    {
        GPBUtil::checkString($var, True);
        $this->participant_metadata = $var;

        return $this;
    }

    




    public function getBypassTranscoding()
    {
        @trigger_error('bypass_transcoding is deprecated.', E_USER_DEPRECATED);
        return isset($this->bypass_transcoding) ? $this->bypass_transcoding : false;
    }

    public function hasBypassTranscoding()
    {
        @trigger_error('bypass_transcoding is deprecated.', E_USER_DEPRECATED);
        return isset($this->bypass_transcoding);
    }

    public function clearBypassTranscoding()
    {
        @trigger_error('bypass_transcoding is deprecated.', E_USER_DEPRECATED);
        unset($this->bypass_transcoding);
    }

    





    public function setBypassTranscoding($var)
    {
        @trigger_error('bypass_transcoding is deprecated.', E_USER_DEPRECATED);
        GPBUtil::checkBool($var);
        $this->bypass_transcoding = $var;

        return $this;
    }

    



    public function getEnableTranscoding()
    {
        return isset($this->enable_transcoding) ? $this->enable_transcoding : false;
    }

    public function hasEnableTranscoding()
    {
        return isset($this->enable_transcoding);
    }

    public function clearEnableTranscoding()
    {
        unset($this->enable_transcoding);
    }

    




    public function setEnableTranscoding($var)
    {
        GPBUtil::checkBool($var);
        $this->enable_transcoding = $var;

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
        GPBUtil::checkMessage($var, \Livekit\IngressAudioOptions::class);
        $this->audio = $var;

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
        GPBUtil::checkMessage($var, \Livekit\IngressVideoOptions::class);
        $this->video = $var;

        return $this;
    }

}

