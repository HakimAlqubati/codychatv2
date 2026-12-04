<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class IngressVideoEncodingOptions extends \Google\Protobuf\Internal\Message
{
    




    protected $video_codec = 0;
    


    protected $frame_rate = 0.0;
    




    private $layers;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitIngress::initOnce();
        parent::__construct($data);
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

    



    public function getFrameRate()
    {
        return $this->frame_rate;
    }

    




    public function setFrameRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->frame_rate = $var;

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

