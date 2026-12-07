<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ChatMessage extends \Google\Protobuf\Internal\Message
{
    




    protected $id = '';
    


    protected $timestamp = 0;
    




    protected $edit_timestamp = null;
    


    protected $message = '';
    




    protected $deleted = false;

    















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

    



    public function getTimestamp()
    {
        return $this->timestamp;
    }

    




    public function setTimestamp($var)
    {
        GPBUtil::checkInt64($var);
        $this->timestamp = $var;

        return $this;
    }

    





    public function getEditTimestamp()
    {
        return isset($this->edit_timestamp) ? $this->edit_timestamp : 0;
    }

    public function hasEditTimestamp()
    {
        return isset($this->edit_timestamp);
    }

    public function clearEditTimestamp()
    {
        unset($this->edit_timestamp);
    }

    






    public function setEditTimestamp($var)
    {
        GPBUtil::checkInt64($var);
        $this->edit_timestamp = $var;

        return $this;
    }

    



    public function getMessage()
    {
        return $this->message;
    }

    




    public function setMessage($var)
    {
        GPBUtil::checkString($var, True);
        $this->message = $var;

        return $this;
    }

    





    public function getDeleted()
    {
        return $this->deleted;
    }

    






    public function setDeleted($var)
    {
        GPBUtil::checkBool($var);
        $this->deleted = $var;

        return $this;
    }

}

