<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class Codec extends \Google\Protobuf\Internal\Message
{
    


    protected $mime = '';
    


    protected $fmtp_line = '';

    









    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getMime()
    {
        return $this->mime;
    }

    




    public function setMime($var)
    {
        GPBUtil::checkString($var, True);
        $this->mime = $var;

        return $this;
    }

    



    public function getFmtpLine()
    {
        return $this->fmtp_line;
    }

    




    public function setFmtpLine($var)
    {
        GPBUtil::checkString($var, True);
        $this->fmtp_line = $var;

        return $this;
    }

}

