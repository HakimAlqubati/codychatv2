<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AliOSSUpload extends \Google\Protobuf\Internal\Message
{
    


    protected $access_key = '';
    


    protected $secret = '';
    


    protected $region = '';
    


    protected $endpoint = '';
    


    protected $bucket = '';

    












    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getAccessKey()
    {
        return $this->access_key;
    }

    




    public function setAccessKey($var)
    {
        GPBUtil::checkString($var, True);
        $this->access_key = $var;

        return $this;
    }

    



    public function getSecret()
    {
        return $this->secret;
    }

    




    public function setSecret($var)
    {
        GPBUtil::checkString($var, True);
        $this->secret = $var;

        return $this;
    }

    



    public function getRegion()
    {
        return $this->region;
    }

    




    public function setRegion($var)
    {
        GPBUtil::checkString($var, True);
        $this->region = $var;

        return $this;
    }

    



    public function getEndpoint()
    {
        return $this->endpoint;
    }

    




    public function setEndpoint($var)
    {
        GPBUtil::checkString($var, True);
        $this->endpoint = $var;

        return $this;
    }

    



    public function getBucket()
    {
        return $this->bucket;
    }

    




    public function setBucket($var)
    {
        GPBUtil::checkString($var, True);
        $this->bucket = $var;

        return $this;
    }

}

