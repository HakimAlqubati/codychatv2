<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AzureBlobUpload extends \Google\Protobuf\Internal\Message
{
    


    protected $account_name = '';
    


    protected $account_key = '';
    


    protected $container_name = '';

    










    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getAccountName()
    {
        return $this->account_name;
    }

    




    public function setAccountName($var)
    {
        GPBUtil::checkString($var, True);
        $this->account_name = $var;

        return $this;
    }

    



    public function getAccountKey()
    {
        return $this->account_key;
    }

    




    public function setAccountKey($var)
    {
        GPBUtil::checkString($var, True);
        $this->account_key = $var;

        return $this;
    }

    



    public function getContainerName()
    {
        return $this->container_name;
    }

    




    public function setContainerName($var)
    {
        GPBUtil::checkString($var, True);
        $this->container_name = $var;

        return $this;
    }

}

