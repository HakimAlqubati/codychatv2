<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RTPMungerState extends \Google\Protobuf\Internal\Message
{
    


    protected $ext_last_sequence_number = 0;
    


    protected $ext_second_last_sequence_number = 0;
    


    protected $ext_last_timestamp = 0;
    


    protected $ext_second_last_timestamp = 0;
    


    protected $last_marker = false;
    


    protected $second_last_marker = false;

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getExtLastSequenceNumber()
    {
        return $this->ext_last_sequence_number;
    }

    




    public function setExtLastSequenceNumber($var)
    {
        GPBUtil::checkUint64($var);
        $this->ext_last_sequence_number = $var;

        return $this;
    }

    



    public function getExtSecondLastSequenceNumber()
    {
        return $this->ext_second_last_sequence_number;
    }

    




    public function setExtSecondLastSequenceNumber($var)
    {
        GPBUtil::checkUint64($var);
        $this->ext_second_last_sequence_number = $var;

        return $this;
    }

    



    public function getExtLastTimestamp()
    {
        return $this->ext_last_timestamp;
    }

    




    public function setExtLastTimestamp($var)
    {
        GPBUtil::checkUint64($var);
        $this->ext_last_timestamp = $var;

        return $this;
    }

    



    public function getExtSecondLastTimestamp()
    {
        return $this->ext_second_last_timestamp;
    }

    




    public function setExtSecondLastTimestamp($var)
    {
        GPBUtil::checkUint64($var);
        $this->ext_second_last_timestamp = $var;

        return $this;
    }

    



    public function getLastMarker()
    {
        return $this->last_marker;
    }

    




    public function setLastMarker($var)
    {
        GPBUtil::checkBool($var);
        $this->last_marker = $var;

        return $this;
    }

    



    public function getSecondLastMarker()
    {
        return $this->second_last_marker;
    }

    




    public function setSecondLastMarker($var)
    {
        GPBUtil::checkBool($var);
        $this->second_last_marker = $var;

        return $this;
    }

}

