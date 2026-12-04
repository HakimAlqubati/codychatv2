<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SIPDispatchRule extends \Google\Protobuf\Internal\Message
{
    protected $rule;

    















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitSip::initOnce();
        parent::__construct($data);
    }

    







    public function getDispatchRuleDirect()
    {
        return $this->readOneof(1);
    }

    public function hasDispatchRuleDirect()
    {
        return $this->hasOneof(1);
    }

    








    public function setDispatchRuleDirect($var)
    {
        GPBUtil::checkMessage($var, \Livekit\SIPDispatchRuleDirect::class);
        $this->writeOneof(1, $var);

        return $this;
    }

    





    public function getDispatchRuleIndividual()
    {
        return $this->readOneof(2);
    }

    public function hasDispatchRuleIndividual()
    {
        return $this->hasOneof(2);
    }

    






    public function setDispatchRuleIndividual($var)
    {
        GPBUtil::checkMessage($var, \Livekit\SIPDispatchRuleIndividual::class);
        $this->writeOneof(2, $var);

        return $this;
    }

    





    public function getDispatchRuleCallee()
    {
        return $this->readOneof(3);
    }

    public function hasDispatchRuleCallee()
    {
        return $this->hasOneof(3);
    }

    






    public function setDispatchRuleCallee($var)
    {
        GPBUtil::checkMessage($var, \Livekit\SIPDispatchRuleCallee::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    


    public function getRule()
    {
        return $this->whichOneof("rule");
    }

}

