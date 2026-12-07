<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SimulcastCodecInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $mime_type = '';
    


    protected $mid = '';
    


    protected $cid = '';
    


    private $layers;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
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

    



    public function getMid()
    {
        return $this->mid;
    }

    




    public function setMid($var)
    {
        GPBUtil::checkString($var, True);
        $this->mid = $var;

        return $this;
    }

    



    public function getCid()
    {
        return $this->cid;
    }

    




    public function setCid($var)
    {
        GPBUtil::checkString($var, True);
        $this->cid = $var;

        return $this;
    }

    



    public function getLayers()
    {
        return $this->layers;
    }

    




    public function setLayers($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\VideoLayer::class);
        $this->layers = $arr;

        return $this;
    }

}

