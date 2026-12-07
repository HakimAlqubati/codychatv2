<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class DirectFileOutput extends \Google\Protobuf\Internal\Message
{
    




    protected $filepath = '';
    




    protected $disable_manifest = false;
    protected $output;

    















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getFilepath()
    {
        return $this->filepath;
    }

    






    public function setFilepath($var)
    {
        GPBUtil::checkString($var, True);
        $this->filepath = $var;

        return $this;
    }

    





    public function getDisableManifest()
    {
        return $this->disable_manifest;
    }

    






    public function setDisableManifest($var)
    {
        GPBUtil::checkBool($var);
        $this->disable_manifest = $var;

        return $this;
    }

    



    public function getS3()
    {
        return $this->readOneof(2);
    }

    public function hasS3()
    {
        return $this->hasOneof(2);
    }

    




    public function setS3($var)
    {
        GPBUtil::checkMessage($var, \Livekit\S3Upload::class);
        $this->writeOneof(2, $var);

        return $this;
    }

    



    public function getGcp()
    {
        return $this->readOneof(3);
    }

    public function hasGcp()
    {
        return $this->hasOneof(3);
    }

    




    public function setGcp($var)
    {
        GPBUtil::checkMessage($var, \Livekit\GCPUpload::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    



    public function getAzure()
    {
        return $this->readOneof(4);
    }

    public function hasAzure()
    {
        return $this->hasOneof(4);
    }

    




    public function setAzure($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AzureBlobUpload::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    



    public function getAliOSS()
    {
        return $this->readOneof(6);
    }

    public function hasAliOSS()
    {
        return $this->hasOneof(6);
    }

    




    public function setAliOSS($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AliOSSUpload::class);
        $this->writeOneof(6, $var);

        return $this;
    }

    


    public function getOutput()
    {
        return $this->whichOneof("output");
    }

}

