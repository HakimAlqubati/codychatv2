<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SipDTMF extends \Google\Protobuf\Internal\Message
{
    


    protected $code = 0;
    


    protected $digit = '';

    









    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getCode()
    {
        return $this->code;
    }

    




    public function setCode($var)
    {
        GPBUtil::checkUint32($var);
        $this->code = $var;

        return $this;
    }

    



    public function getDigit()
    {
        return $this->digit;
    }

    




    public function setDigit($var)
    {
        GPBUtil::checkString($var, True);
        $this->digit = $var;

        return $this;
    }

}

