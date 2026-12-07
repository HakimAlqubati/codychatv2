<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class ClientInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $sdk = 0;
    


    protected $version = '';
    


    protected $protocol = 0;
    


    protected $os = '';
    


    protected $os_version = '';
    


    protected $device_model = '';
    


    protected $browser = '';
    


    protected $browser_version = '';
    


    protected $address = '';
    




    protected $network = '';

    


















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getSdk()
    {
        return $this->sdk;
    }

    




    public function setSdk($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ClientInfo\SDK::class);
        $this->sdk = $var;

        return $this;
    }

    



    public function getVersion()
    {
        return $this->version;
    }

    




    public function setVersion($var)
    {
        GPBUtil::checkString($var, True);
        $this->version = $var;

        return $this;
    }

    



    public function getProtocol()
    {
        return $this->protocol;
    }

    




    public function setProtocol($var)
    {
        GPBUtil::checkInt32($var);
        $this->protocol = $var;

        return $this;
    }

    



    public function getOs()
    {
        return $this->os;
    }

    




    public function setOs($var)
    {
        GPBUtil::checkString($var, True);
        $this->os = $var;

        return $this;
    }

    



    public function getOsVersion()
    {
        return $this->os_version;
    }

    




    public function setOsVersion($var)
    {
        GPBUtil::checkString($var, True);
        $this->os_version = $var;

        return $this;
    }

    



    public function getDeviceModel()
    {
        return $this->device_model;
    }

    




    public function setDeviceModel($var)
    {
        GPBUtil::checkString($var, True);
        $this->device_model = $var;

        return $this;
    }

    



    public function getBrowser()
    {
        return $this->browser;
    }

    




    public function setBrowser($var)
    {
        GPBUtil::checkString($var, True);
        $this->browser = $var;

        return $this;
    }

    



    public function getBrowserVersion()
    {
        return $this->browser_version;
    }

    




    public function setBrowserVersion($var)
    {
        GPBUtil::checkString($var, True);
        $this->browser_version = $var;

        return $this;
    }

    



    public function getAddress()
    {
        return $this->address;
    }

    




    public function setAddress($var)
    {
        GPBUtil::checkString($var, True);
        $this->address = $var;

        return $this;
    }

    





    public function getNetwork()
    {
        return $this->network;
    }

    






    public function setNetwork($var)
    {
        GPBUtil::checkString($var, True);
        $this->network = $var;

        return $this;
    }

}

