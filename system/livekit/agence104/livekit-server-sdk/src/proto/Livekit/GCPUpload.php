<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class GCPUpload extends \Google\Protobuf\Internal\Message
{
    




    protected $credentials = '';
    


    protected $bucket = '';
    


    protected $proxy = null;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getCredentials()
    {
        return $this->credentials;
    }

    






    public function setCredentials($var)
    {
        GPBUtil::checkString($var, True);
        $this->credentials = $var;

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

    



    public function getProxy()
    {
        return $this->proxy;
    }

    public function hasProxy()
    {
        return isset($this->proxy);
    }

    public function clearProxy()
    {
        unset($this->proxy);
    }

    




    public function setProxy($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ProxyConfig::class);
        $this->proxy = $var;

        return $this;
    }

}

