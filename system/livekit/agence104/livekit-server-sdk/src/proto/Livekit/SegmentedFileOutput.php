<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class SegmentedFileOutput extends \Google\Protobuf\Internal\Message
{
    




    protected $protocol = 0;
    




    protected $filename_prefix = '';
    




    protected $playlist_name = '';
    




    protected $live_playlist_name = '';
    




    protected $segment_duration = 0;
    




    protected $filename_suffix = 0;
    




    protected $disable_manifest = false;
    protected $output;

    

























    public function __construct($data = NULL) {
        \GPBMetadata\LivekitEgress::initOnce();
        parent::__construct($data);
    }

    





    public function getProtocol()
    {
        return $this->protocol;
    }

    






    public function setProtocol($var)
    {
        GPBUtil::checkEnum($var, \Livekit\SegmentedFileProtocol::class);
        $this->protocol = $var;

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

    





    public function getPlaylistName()
    {
        return $this->playlist_name;
    }

    






    public function setPlaylistName($var)
    {
        GPBUtil::checkString($var, True);
        $this->playlist_name = $var;

        return $this;
    }

    





    public function getLivePlaylistName()
    {
        return $this->live_playlist_name;
    }

    






    public function setLivePlaylistName($var)
    {
        GPBUtil::checkString($var, True);
        $this->live_playlist_name = $var;

        return $this;
    }

    





    public function getSegmentDuration()
    {
        return $this->segment_duration;
    }

    






    public function setSegmentDuration($var)
    {
        GPBUtil::checkUint32($var);
        $this->segment_duration = $var;

        return $this;
    }

    





    public function getFilenameSuffix()
    {
        return $this->filename_suffix;
    }

    






    public function setFilenameSuffix($var)
    {
        GPBUtil::checkEnum($var, \Livekit\SegmentedFileSuffix::class);
        $this->filename_suffix = $var;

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
        return $this->readOneof(5);
    }

    public function hasS3()
    {
        return $this->hasOneof(5);
    }

    




    public function setS3($var)
    {
        GPBUtil::checkMessage($var, \Livekit\S3Upload::class);
        $this->writeOneof(5, $var);

        return $this;
    }

    



    public function getGcp()
    {
        return $this->readOneof(6);
    }

    public function hasGcp()
    {
        return $this->hasOneof(6);
    }

    




    public function setGcp($var)
    {
        GPBUtil::checkMessage($var, \Livekit\GCPUpload::class);
        $this->writeOneof(6, $var);

        return $this;
    }

    



    public function getAzure()
    {
        return $this->readOneof(7);
    }

    public function hasAzure()
    {
        return $this->hasOneof(7);
    }

    




    public function setAzure($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AzureBlobUpload::class);
        $this->writeOneof(7, $var);

        return $this;
    }

    



    public function getAliOSS()
    {
        return $this->readOneof(9);
    }

    public function hasAliOSS()
    {
        return $this->hasOneof(9);
    }

    




    public function setAliOSS($var)
    {
        GPBUtil::checkMessage($var, \Livekit\AliOSSUpload::class);
        $this->writeOneof(9, $var);

        return $this;
    }

    


    public function getOutput()
    {
        return $this->whichOneof("output");
    }

}

