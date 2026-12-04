<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class TranscriptionSegment extends \Google\Protobuf\Internal\Message
{
    


    protected $id = '';
    


    protected $text = '';
    


    protected $start_time = 0;
    


    protected $end_time = 0;
    


    protected $final = false;
    


    protected $language = '';

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getId()
    {
        return $this->id;
    }

    




    public function setId($var)
    {
        GPBUtil::checkString($var, True);
        $this->id = $var;

        return $this;
    }

    



    public function getText()
    {
        return $this->text;
    }

    




    public function setText($var)
    {
        GPBUtil::checkString($var, True);
        $this->text = $var;

        return $this;
    }

    



    public function getStartTime()
    {
        return $this->start_time;
    }

    




    public function setStartTime($var)
    {
        GPBUtil::checkUint64($var);
        $this->start_time = $var;

        return $this;
    }

    



    public function getEndTime()
    {
        return $this->end_time;
    }

    




    public function setEndTime($var)
    {
        GPBUtil::checkUint64($var);
        $this->end_time = $var;

        return $this;
    }

    



    public function getFinal()
    {
        return $this->final;
    }

    




    public function setFinal($var)
    {
        GPBUtil::checkBool($var);
        $this->final = $var;

        return $this;
    }

    



    public function getLanguage()
    {
        return $this->language;
    }

    




    public function setLanguage($var)
    {
        GPBUtil::checkString($var, True);
        $this->language = $var;

        return $this;
    }

}

