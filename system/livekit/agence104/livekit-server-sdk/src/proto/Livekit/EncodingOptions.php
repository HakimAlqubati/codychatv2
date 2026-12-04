<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class EncodingOptions extends \Google\Protobuf\Internal\Message
{
    




    protected $width = 0;
    




    protected $height = 0;
    




    protected $depth = 0;
    




    protected $framerate = 0;
    




    protected $audio_codec = 0;
    




    protected $audio_bitrate = 0;
    




    protected $audio_quality = 0;
    




    protected $audio_frequency = 0;
    




    protected $video_codec = 0;
    




    protected $video_bitrate = 0;
    




    protected $video_quality = 0;
    




    protected $key_frame_interval = 0.0;

    































    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getWidth()
    {
        return $this->width;
    }

    






    public function setWidth($var)
    {
        GPBUtil::checkInt32($var);
        $this->width = $var;

        return $this;
    }

    





    public function getHeight()
    {
        return $this->height;
    }

    






    public function setHeight($var)
    {
        GPBUtil::checkInt32($var);
        $this->height = $var;

        return $this;
    }

    





    public function getDepth()
    {
        return $this->depth;
    }

    






    public function setDepth($var)
    {
        GPBUtil::checkInt32($var);
        $this->depth = $var;

        return $this;
    }

    





    public function getFramerate()
    {
        return $this->framerate;
    }

    






    public function setFramerate($var)
    {
        GPBUtil::checkInt32($var);
        $this->framerate = $var;

        return $this;
    }

    





    public function getAudioCodec()
    {
        return $this->audio_codec;
    }

    






    public function setAudioCodec($var)
    {
        GPBUtil::checkEnum($var, \Livekit\AudioCodec::class);
        $this->audio_codec = $var;

        return $this;
    }

    





    public function getAudioBitrate()
    {
        return $this->audio_bitrate;
    }

    






    public function setAudioBitrate($var)
    {
        GPBUtil::checkInt32($var);
        $this->audio_bitrate = $var;

        return $this;
    }

    





    public function getAudioQuality()
    {
        return $this->audio_quality;
    }

    






    public function setAudioQuality($var)
    {
        GPBUtil::checkInt32($var);
        $this->audio_quality = $var;

        return $this;
    }

    





    public function getAudioFrequency()
    {
        return $this->audio_frequency;
    }

    






    public function setAudioFrequency($var)
    {
        GPBUtil::checkInt32($var);
        $this->audio_frequency = $var;

        return $this;
    }

    





    public function getVideoCodec()
    {
        return $this->video_codec;
    }

    






    public function setVideoCodec($var)
    {
        GPBUtil::checkEnum($var, \Livekit\VideoCodec::class);
        $this->video_codec = $var;

        return $this;
    }

    





    public function getVideoBitrate()
    {
        return $this->video_bitrate;
    }

    






    public function setVideoBitrate($var)
    {
        GPBUtil::checkInt32($var);
        $this->video_bitrate = $var;

        return $this;
    }

    





    public function getVideoQuality()
    {
        return $this->video_quality;
    }

    






    public function setVideoQuality($var)
    {
        GPBUtil::checkInt32($var);
        $this->video_quality = $var;

        return $this;
    }

    





    public function getKeyFrameInterval()
    {
        return $this->key_frame_interval;
    }

    






    public function setKeyFrameInterval($var)
    {
        GPBUtil::checkDouble($var);
        $this->key_frame_interval = $var;

        return $this;
    }

}

