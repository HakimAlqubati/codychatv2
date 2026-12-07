<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SpeakerInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $sid = '';
    




    protected $level = 0.0;
    




    protected $active = false;

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getSid()
    {
        return $this->sid;
    }

    




    public function setSid($var)
    {
        GPBUtil::checkString($var, True);
        $this->sid = $var;

        return $this;
    }

    





    public function getLevel()
    {
        return $this->level;
    }

    






    public function setLevel($var)
    {
        GPBUtil::checkFloat($var);
        $this->level = $var;

        return $this;
    }

    





    public function getActive()
    {
        return $this->active;
    }

    






    public function setActive($var)
    {
        GPBUtil::checkBool($var);
        $this->active = $var;

        return $this;
    }

}

