<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class PlayoutDelay extends \Google\Protobuf\Internal\Message
{
    


    protected $enabled = false;
    


    protected $min = 0;
    


    protected $max = 0;

    










    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getEnabled()
    {
        return $this->enabled;
    }

    




    public function setEnabled($var)
    {
        GPBUtil::checkBool($var);
        $this->enabled = $var;

        return $this;
    }

    



    public function getMin()
    {
        return $this->min;
    }

    




    public function setMin($var)
    {
        GPBUtil::checkUint32($var);
        $this->min = $var;

        return $this;
    }

    



    public function getMax()
    {
        return $this->max;
    }

    




    public function setMax($var)
    {
        GPBUtil::checkUint32($var);
        $this->max = $var;

        return $this;
    }

}

