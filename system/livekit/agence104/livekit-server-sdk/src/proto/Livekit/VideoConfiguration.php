<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class VideoConfiguration extends \Google\Protobuf\Internal\Message
{
    


    protected $hardware_encoder = 0;

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getHardwareEncoder()
    {
        return $this->hardware_encoder;
    }

    




    public function setHardwareEncoder($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ClientConfigSetting::class);
        $this->hardware_encoder = $var;

        return $this;
    }

}

