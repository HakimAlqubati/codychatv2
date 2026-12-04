<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class DeleteSIPDispatchRuleRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $sip_dispatch_rule_id = '';

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitSip::initOnce();
        parent::__construct($data);
    }

    



    public function getSipDispatchRuleId()
    {
        return $this->sip_dispatch_rule_id;
    }

    




    public function setSipDispatchRuleId($var)
    {
        GPBUtil::checkString($var, True);
        $this->sip_dispatch_rule_id = $var;

        return $this;
    }

}

