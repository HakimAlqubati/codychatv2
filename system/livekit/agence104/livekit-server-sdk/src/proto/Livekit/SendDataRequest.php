<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class SendDataRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $room = '';
    


    protected $data = '';
    


    protected $kind = 0;
    





    private $destination_sids;
    




    private $destination_identities;
    


    protected $topic = null;

    















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitRoom::initOnce();
        parent::__construct($data);
    }

    



    public function getRoom()
    {
        return $this->room;
    }

    




    public function setRoom($var)
    {
        GPBUtil::checkString($var, True);
        $this->room = $var;

        return $this;
    }

    



    public function getData()
    {
        return $this->data;
    }

    




    public function setData($var)
    {
        GPBUtil::checkString($var, False);
        $this->data = $var;

        return $this;
    }

    



    public function getKind()
    {
        return $this->kind;
    }

    




    public function setKind($var)
    {
        GPBUtil::checkEnum($var, \Livekit\DataPacket\Kind::class);
        $this->kind = $var;

        return $this;
    }

    






    public function getDestinationSids()
    {
        @trigger_error('destination_sids is deprecated.', E_USER_DEPRECATED);
        return $this->destination_sids;
    }

    







    public function setDestinationSids($var)
    {
        @trigger_error('destination_sids is deprecated.', E_USER_DEPRECATED);
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->destination_sids = $arr;

        return $this;
    }

    





    public function getDestinationIdentities()
    {
        return $this->destination_identities;
    }

    






    public function setDestinationIdentities($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::STRING);
        $this->destination_identities = $arr;

        return $this;
    }

    



    public function getTopic()
    {
        return isset($this->topic) ? $this->topic : '';
    }

    public function hasTopic()
    {
        return isset($this->topic);
    }

    public function clearTopic()
    {
        unset($this->topic);
    }

    




    public function setTopic($var)
    {
        GPBUtil::checkString($var, True);
        $this->topic = $var;

        return $this;
    }

}

