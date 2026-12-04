<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateOutputsRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $egress_id = '';
    


    private $add_image_outputs;
    


    private $remove_image_outputs;

    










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

    



    public function getAddImageOutputs()
    {
        return $this->add_image_outputs;
    }

    




    public function setAddImageOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\ImageOutput::class);
        $this->add_image_outputs = $arr;

        return $this;
    }

    



    public function getRemoveImageOutputs()
    {
        return $this->remove_image_outputs;
    }

    




    public function setRemoveImageOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\ImageOutput::class);
        $this->remove_image_outputs = $arr;

        return $this;
    }

}

