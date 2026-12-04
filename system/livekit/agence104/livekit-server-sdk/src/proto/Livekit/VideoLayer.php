<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class VideoLayer extends \Google\Protobuf\Internal\Message
{
    




    protected $quality = 0;
    


    protected $width = 0;
    


    protected $height = 0;
    




    protected $bitrate = 0;
    


    protected $ssrc = 0;

    














    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    





    public function getQuality()
    {
        return $this->quality;
    }

    






    public function setQuality($var)
    {
        GPBUtil::checkEnum($var, \Livekit\VideoQuality::class);
        $this->quality = $var;

        return $this;
    }

    



    public function getWidth()
    {
        return $this->width;
    }

    




    public function setWidth($var)
    {
        GPBUtil::checkUint32($var);
        $this->width = $var;

        return $this;
    }

    



    public function getHeight()
    {
        return $this->height;
    }

    




    public function setHeight($var)
    {
        GPBUtil::checkUint32($var);
        $this->height = $var;

        return $this;
    }

    





    public function getBitrate()
    {
        return $this->bitrate;
    }

    






    public function setBitrate($var)
    {
        GPBUtil::checkUint32($var);
        $this->bitrate = $var;

        return $this;
    }

    



    public function getSsrc()
    {
        return $this->ssrc;
    }

    




    public function setSsrc($var)
    {
        GPBUtil::checkUint32($var);
        $this->ssrc = $var;

        return $this;
    }

}

