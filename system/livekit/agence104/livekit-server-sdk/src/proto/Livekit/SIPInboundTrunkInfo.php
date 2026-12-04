<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SIPInboundTrunkInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $sip_trunk_id = '';
    




    protected $name = '';
    




    protected $metadata = '';
    





    private $numbers;
    





    private $allowed_addresses;
    





    private $allowed_numbers;
    





    protected $auth_username = '';
    


    protected $auth_password = '';

    

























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

    





    public function getName()
    {
        return $this->name;
    }

    






    public function setName($var)
    {
        GPBUtil::checkString($var, True);
        $this->name = $var;

        return $this;
    }

    





    public function getMetadata()
    {
        return $this->metadata;
    }

    






    public function setMetadata($var)
    {
        GPBUtil::checkString($var, True);
        $this->metadata = $var;

        return $this;
    }

    






    public function getNumbers()
    {
        return $this->numbers;
    }

    







    public function setNumbers($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->numbers = $arr;

        return $this;
    }

    






    public function getAllowedAddresses()
    {
        return $this->allowed_addresses;
    }

    







    public function setAllowedAddresses($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->allowed_addresses = $arr;

        return $this;
    }

    






    public function getAllowedNumbers()
    {
        return $this->allowed_numbers;
    }

    







    public function setAllowedNumbers($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->allowed_numbers = $arr;

        return $this;
    }

    






    public function getAuthUsername()
    {
        return $this->auth_username;
    }

    







    public function setAuthUsername($var)
    {
        GPBUtil::checkString($var, True);
        $this->auth_username = $var;

        return $this;
    }

    



    public function getAuthPassword()
    {
        return $this->auth_password;
    }

    




    public function setAuthPassword($var)
    {
        GPBUtil::checkString($var, True);
        $this->auth_password = $var;

        return $this;
    }

}

