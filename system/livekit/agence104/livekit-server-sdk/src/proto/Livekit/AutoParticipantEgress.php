<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class AutoParticipantEgress extends \Google\Protobuf\Internal\Message
{
    


    private $file_outputs;
    


    private $segment_outputs;
    protected $options;

    













    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getPreset()
    {
        return $this->readOneof(1);
    }

    public function hasPreset()
    {
        return $this->hasOneof(1);
    }

    






    public function setPreset($var)
    {
        GPBUtil::checkEnum($var, \Livekit\EncodingOptionsPreset::class);
        $this->writeOneof(1, $var);

        return $this;
    }

    





    public function getAdvanced()
    {
        return $this->readOneof(2);
    }

    public function hasAdvanced()
    {
        return $this->hasOneof(2);
    }

    






    public function setAdvanced($var)
    {
        GPBUtil::checkMessage($var, \Livekit\EncodingOptions::class);
        $this->writeOneof(2, $var);

        return $this;
    }

    



    public function getFileOutputs()
    {
        return $this->file_outputs;
    }

    




    public function setFileOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\EncodedFileOutput::class);
        $this->file_outputs = $arr;

        return $this;
    }

    



    public function getSegmentOutputs()
    {
        return $this->segment_outputs;
    }

    




    public function setSegmentOutputs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\SegmentedFileOutput::class);
        $this->segment_outputs = $arr;

        return $this;
    }

    


    public function getOptions()
    {
        return $this->whichOneof("options");
    }

}

