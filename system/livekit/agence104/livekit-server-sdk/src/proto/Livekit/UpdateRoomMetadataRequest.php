<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class UpdateRoomMetadataRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $room = '';
    




    protected $metadata = '';

    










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

