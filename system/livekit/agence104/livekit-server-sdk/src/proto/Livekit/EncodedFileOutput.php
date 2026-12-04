<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class EncodedFileOutput extends \Google\Protobuf\Internal\Message
{
    




    protected $file_type = 0;
    




    protected $filepath = '';
    




    protected $disable_manifest = false;
    protected $output;

    

















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getFileType()
    {
        return $this->file_type;
    }

    






    public function setFileType($var)
    {
        GPBUtil::checkEnum($var, \Livekit\EncodedFileType::class);
        $this->file_type = $var;

        return $this;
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
        return $this->readOneof(3);
    }

    public function hasS3()
    {
        return $this->hasOneof(3);
    }

    




    public function setS3($var)
    {
        GPBUtil::checkMessage($var, \Livekit\S3Upload::class);
        $this->writeOneof(3, $var);

        return $this;
    }

    



    public function getGcp()
    {
        return $this->readOneof(4);
    }

    public function hasGcp()
    {
        return $this->hasOneof(4);
    }

    




    public function setGcp($var)
    {
        GPBUtil::checkMessage($var, \Livekit\GCPUpload::class);
        $this->writeOneof(4, $var);

        return $this;
    }

    



    public function getAzure()
    {
        return $this->readOneof(5);
    }

    public function hasAzure()
    {
        return $this->hasOneof(5);
    }

    




    public function setAzure($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AzureBlobUpload::class);
        $this->writeOneof(5, $var);

        return $this;
    }

    



    public function getAliOSS()
    {
        return $this->readOneof(7);
    }

    public function hasAliOSS()
    {
        return $this->hasOneof(7);
    }

    




    public function setAliOSS($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AliOSSUpload::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    


    public function getOutput()
    {
        return $this->whichOneof("output");
    }

}

