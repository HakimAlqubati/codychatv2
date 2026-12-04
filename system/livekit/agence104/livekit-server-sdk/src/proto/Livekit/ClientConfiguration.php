<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class ClientConfiguration extends \Google\Protobuf\Internal\Message
{
    


    protected $video = null;
    


    protected $screen = null;
    


    protected $resume_connection = 0;
    


    protected $disabled_codecs = null;
    


    protected $force_relay = 0;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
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
        GPBUtil::checkMessage($var, \Livekit\VideoConfiguration::class);
        $this->video = $var;

        return $this;
    }

    



    public function getScreen()
    {
        return $this->screen;
    }

    public function hasScreen()
    {
        return isset($this->screen);
    }

    public function clearScreen()
    {
        unset($this->screen);
    }

    




    public function setScreen($var)
    {
        GPBUtil::checkMessage($var, \Livekit\VideoConfiguration::class);
        $this->screen = $var;

        return $this;
    }

    



    public function getResumeConnection()
    {
        return $this->resume_connection;
    }

    




    public function setResumeConnection($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ClientConfigSetting::class);
        $this->resume_connection = $var;

        return $this;
    }

    



    public function getDisabledCodecs()
    {
        return $this->disabled_codecs;
    }

    public function hasDisabledCodecs()
    {
        return isset($this->disabled_codecs);
    }

    public function clearDisabledCodecs()
    {
        unset($this->disabled_codecs);
    }

    




    public function setDisabledCodecs($var)
    {
        GPBUtil::checkMessage($var, \Livekit\DisabledCodecs::class);
        $this->disabled_codecs = $var;

        return $this;
    }

    



    public function getForceRelay()
    {
        return $this->force_relay;
    }

    




    public function setForceRelay($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ClientConfigSetting::class);
        $this->force_relay = $var;

        return $this;
    }

}

