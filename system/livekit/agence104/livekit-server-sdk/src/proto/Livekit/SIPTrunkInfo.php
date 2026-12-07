<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SIPTrunkInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $sip_trunk_id = '';
    


    protected $kind = 0;
    





    private $inbound_addresses;
    




    protected $outbound_address = '';
    




    protected $outbound_number = '';
    




    protected $transport = 0;
    



    private $inbound_numbers_regex;
    






    private $inbound_numbers;
    





    protected $inbound_username = '';
    


    protected $inbound_password = '';
    


    protected $outbound_username = '';
    


    protected $outbound_password = '';
    




    protected $name = '';
    




    protected $metadata = '';

    

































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

    



    public function getKind()
    {
        return $this->kind;
    }

    




    public function setKind($var)
    {
        GPBUtil::checkEnum($var, \Livekit\SIPTrunkInfo\TrunkKind::class);
        $this->kind = $var;

        return $this;
    }

    






    public function getInboundAddresses()
    {
        return $this->inbound_addresses;
    }

    







    public function setInboundAddresses($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->inbound_addresses = $arr;

        return $this;
    }

    





    public function getOutboundAddress()
    {
        return $this->outbound_address;
    }

    






    public function setOutboundAddress($var)
    {
        GPBUtil::checkString($var, True);
        $this->outbound_address = $var;

        return $this;
    }

    





    public function getOutboundNumber()
    {
        return $this->outbound_number;
    }

    






    public function setOutboundNumber($var)
    {
        GPBUtil::checkString($var, True);
        $this->outbound_number = $var;

        return $this;
    }

    





    public function getTransport()
    {
        return $this->transport;
    }

    






    public function setTransport($var)
    {
        GPBUtil::checkEnum($var, \Livekit\SIPTransport::class);
        $this->transport = $var;

        return $this;
    }

    




    public function getInboundNumbersRegex()
    {
        @trigger_error('inbound_numbers_regex is deprecated.', E_USER_DEPRECATED);
        return $this->inbound_numbers_regex;
    }

    





    public function setInboundNumbersRegex($var)
    {
        @trigger_error('inbound_numbers_regex is deprecated.', E_USER_DEPRECATED);
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->inbound_numbers_regex = $arr;

        return $this;
    }

    







    public function getInboundNumbers()
    {
        return $this->inbound_numbers;
    }

    








    public function setInboundNumbers($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->inbound_numbers = $arr;

        return $this;
    }

    






    public function getInboundUsername()
    {
        return $this->inbound_username;
    }

    







    public function setInboundUsername($var)
    {
        GPBUtil::checkString($var, True);
        $this->inbound_username = $var;

        return $this;
    }

    



    public function getInboundPassword()
    {
        return $this->inbound_password;
    }

    




    public function setInboundPassword($var)
    {
        GPBUtil::checkString($var, True);
        $this->inbound_password = $var;

        return $this;
    }

    



    public function getOutboundUsername()
    {
        return $this->outbound_username;
    }

    




    public function setOutboundUsername($var)
    {
        GPBUtil::checkString($var, True);
        $this->outbound_username = $var;

        return $this;
    }

    



    public function getOutboundPassword()
    {
        return $this->outbound_password;
    }

    




    public function setOutboundPassword($var)
    {
        GPBUtil::checkString($var, True);
        $this->outbound_password = $var;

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

}

