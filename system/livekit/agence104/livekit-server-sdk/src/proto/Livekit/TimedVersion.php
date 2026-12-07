<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class TimedVersion extends \Google\Protobuf\Internal\Message
{
    


    protected $unix_micro = 0;
    


    protected $ticks = 0;

    









    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getUnixMicro()
    {
        return $this->unix_micro;
    }

    




    public function setUnixMicro($var)
    {
        GPBUtil::checkInt64($var);
        $this->unix_micro = $var;

        return $this;
    }

    



    public function getTicks()
    {
        return $this->ticks;
    }

    




    public function setTicks($var)
    {
        GPBUtil::checkInt32($var);
        $this->ticks = $var;

        return $this;
    }

}

