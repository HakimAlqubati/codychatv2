<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class ImageOutput extends \Google\Protobuf\Internal\Message
{
    




    protected $capture_interval = 0;
    




    protected $width = 0;
    




    protected $height = 0;
    




    protected $filename_prefix = '';
    




    protected $filename_suffix = 0;
    




    protected $image_codec = 0;
    




    protected $disable_manifest = false;
    protected $output;

    

























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getCaptureInterval()
    {
        return $this->capture_interval;
    }

    






    public function setCaptureInterval($var)
    {
        GPBUtil::checkUint32($var);
        $this->capture_interval = $var;

        return $this;
    }

    





    public function getWidth()
    {
        return $this->width;
    }

    






    public function setWidth($var)
    {
        GPBUtil::checkInt32($var);
        $this->width = $var;

        return $this;
    }

    





    public function getHeight()
    {
        return $this->height;
    }

    






    public function setHeight($var)
    {
        GPBUtil::checkInt32($var);
        $this->height = $var;

        return $this;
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

    





    public function getFilenameSuffix()
    {
        return $this->filename_suffix;
    }

    






    public function setFilenameSuffix($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ImageFileSuffix::class);
        $this->filename_suffix = $var;

        return $this;
    }

    





    public function getImageCodec()
    {
        return $this->image_codec;
    }

    






    public function setImageCodec($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ImageCodec::class);
        $this->image_codec = $var;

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
        return $this->readOneof(8);
    }

    public function hasS3()
    {
        return $this->hasOneof(8);
    }

    




    public function setS3($var)
    {
        GPBUtil::checkMessage($var, \Livekit\S3Upload::class);
        $this->writeOneof(8, $var);

        return $this;
    }

    



    public function getGcp()
    {
        return $this->readOneof(9);
    }

    public function hasGcp()
    {
        return $this->hasOneof(9);
    }

    




    public function setGcp($var)
    {
        GPBUtil::checkMessage($var, \Livekit\GCPUpload::class);
        $this->writeOneof(9, $var);

        return $this;
    }

    



    public function getAzure()
    {
        return $this->readOneof(10);
    }

    public function hasAzure()
    {
        return $this->hasOneof(10);
    }

    




    public function setAzure($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AzureBlobUpload::class);
        $this->writeOneof(10, $var);

        return $this;
    }

    



    public function getAliOSS()
    {
        return $this->readOneof(11);
    }

    public function hasAliOSS()
    {
        return $this->hasOneof(11);
    }

    




    public function setAliOSS($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AliOSSUpload::class);
        $this->writeOneof(11, $var);

        return $this;
    }

    


    public function getOutput()
    {
        return $this->whichOneof("output");
    }

}

