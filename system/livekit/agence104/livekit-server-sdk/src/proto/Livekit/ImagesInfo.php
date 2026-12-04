<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ImagesInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $filename_prefix = '';
    


    protected $image_count = 0;
    


    protected $started_at = 0;
    


    protected $ended_at = 0;

    











    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    



    public function getFilenamePrefix()
    {
        return $this->filename_prefix;
    }

    




    public function setFilenamePrefix($var)
    {
        GPBUtil::checkString($var, True);
        $this->filename_prefix = $var;

        return $this;
    }

    



    public function getImageCount()
    {
        return $this->image_count;
    }

    




    public function setImageCount($var)
    {
        GPBUtil::checkInt64($var);
        $this->image_count = $var;

        return $this;
    }

    



    public function getStartedAt()
    {
        return $this->started_at;
    }

    




    public function setStartedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->started_at = $var;

        return $this;
    }

    



    public function getEndedAt()
    {
        return $this->ended_at;
    }

    




    public function setEndedAt($var)
    {
        GPBUtil::checkInt64($var);
        $this->ended_at = $var;

        return $this;
    }

}

