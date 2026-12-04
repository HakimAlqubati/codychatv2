<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateLayoutRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $egress_id = '';
    


    protected $layout = '';

    









    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getEgressId()
    {
        return $this->egress_id;
    }

    




    public function setEgressId($var)
    {
        GPBUtil::checkString($var, True);
        $this->egress_id = $var;

        return $this;
    }

    



    public function getLayout()
    {
        return $this->layout;
    }

    




    public function setLayout($var)
    {
        GPBUtil::checkString($var, True);
        $this->layout = $var;

        return $this;
    }

}

