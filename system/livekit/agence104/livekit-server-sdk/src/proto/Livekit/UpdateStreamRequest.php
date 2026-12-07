<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateStreamRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $egress_id = '';
    


    private $add_output_urls;
    


    private $remove_output_urls;

    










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

    



    public function getAddOutputUrls()
    {
        return $this->add_output_urls;
    }

    




    public function setAddOutputUrls($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->add_output_urls = $arr;

        return $this;
    }

    



    public function getRemoveOutputUrls()
    {
        return $this->remove_output_urls;
    }

    




    public function setRemoveOutputUrls($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->remove_output_urls = $arr;

        return $this;
    }

}

