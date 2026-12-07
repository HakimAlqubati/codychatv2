<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class StreamOutput extends \Google\Protobuf\Internal\Message
{
    




    protected $protocol = 0;
    




    private $urls;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getProtocol()
    {
        return $this->protocol;
    }

    






    public function setProtocol($var)
    {
        GPBUtil::checkEnum($var, \Livekit\StreamProtocol::class);
        $this->protocol = $var;

        return $this;
    }

    





    public function getUrls()
    {
        return $this->urls;
    }

    






    public function setUrls($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->urls = $arr;

        return $this;
    }

}

