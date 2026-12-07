<?php
 
 

namespace Google\Protobuf;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;







class SourceContext extends \Google\Protobuf\Internal\Message
{
    





    protected $file_name = '';

    










    public function __construct($data = NULL) {
        \GPBMetadata\Google\Protobuf\SourceContext::initOnce();
        parent::__construct($data);
    }

    






    public function getFileName()
    {
        return $this->file_name;
    }

    







    public function setFileName($var)
    {
        GPBUtil::checkString($var, True);
        $this->file_name = $var;

        return $this;
    }

}

