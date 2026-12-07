<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class DeleteSIPTrunkRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $sip_trunk_id = '';

    








    public function __construct($data = NULL) {
        \GPBMetadata\LivekitSip::initOnce();
        parent::__construct($data);
    }

    



    public function getSipTrunkId()
    {
        return $this->sip_trunk_id;
    }

    




    public function setSipTrunkId($var)
    {
        GPBUtil::checkString($var, True);
        $this->sip_trunk_id = $var;

        return $this;
    }

}

