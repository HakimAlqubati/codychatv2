<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class S3Upload extends \Google\Protobuf\Internal\Message
{
    


    protected $access_key = '';
    


    protected $secret = '';
    


    protected $session_token = '';
    


    protected $region = '';
    


    protected $endpoint = '';
    


    protected $bucket = '';
    


    protected $force_path_style = false;
    


    private $metadata;
    


    protected $tagging = '';
    




    protected $content_disposition = '';
    


    protected $proxy = null;

    



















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

    



    public function getSessionToken()
    {
        return $this->session_token;
    }

    




    public function setSessionToken($var)
    {
        GPBUtil::checkString($var, True);
        $this->session_token = $var;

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

    



    public function getForcePathStyle()
    {
        return $this->force_path_style;
    }

    




    public function setForcePathStyle($var)
    {
        GPBUtil::checkBool($var);
        $this->force_path_style = $var;

        return $this;
    }

    



    public function getMetadata()
    {
        return $this->metadata;
    }

    




    public function setMetadata($var)
    {
        $arr = GPBUtil::checkMapField($var, \Google\Protobuf\Internal\GPBType::STRING, \Google\Protobuf\Internal\GPBType::STRING);
        $this->metadata = $arr;

        return $this;
    }

    



    public function getTagging()
    {
        return $this->tagging;
    }

    




    public function setTagging($var)
    {
        GPBUtil::checkString($var, True);
        $this->tagging = $var;

        return $this;
    }

    





    public function getContentDisposition()
    {
        return $this->content_disposition;
    }

    






    public function setContentDisposition($var)
    {
        GPBUtil::checkString($var, True);
        $this->content_disposition = $var;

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

