<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class InputVideoState extends \Google\Protobuf\Internal\Message
{
    


    protected $mime_type = '';
    


    protected $average_bitrate = 0;
    


    protected $width = 0;
    


    protected $height = 0;
    


    protected $framerate = 0.0;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
    }

    



    public function getMimeType()
    {
        return $this->mime_type;
    }

    




    public function setMimeType($var)
    {
        GPBUtil::checkString($var, True);
        $this->mime_type = $var;

        return $this;
    }

    



    public function getAverageBitrate()
    {
        return $this->average_bitrate;
    }

    




    public function setAverageBitrate($var)
    {
        GPBUtil::checkUint32($var);
        $this->average_bitrate = $var;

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

    



    public function getFramerate()
    {
        return $this->framerate;
    }

    




    public function setFramerate($var)
    {
        GPBUtil::checkDouble($var);
        $this->framerate = $var;

        return $this;
    }

}

