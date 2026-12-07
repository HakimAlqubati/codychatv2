<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class TrackInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $sid = '';
    


    protected $type = 0;
    


    protected $name = '';
    


    protected $muted = false;
    





    protected $width = 0;
    




    protected $height = 0;
    




    protected $simulcast = false;
    




    protected $disable_dtx = false;
    




    protected $source = 0;
    


    private $layers;
    




    protected $mime_type = '';
    


    protected $mid = '';
    


    private $codecs;
    


    protected $stereo = false;
    




    protected $disable_red = false;
    


    protected $encryption = 0;
    


    protected $stream = '';
    


    protected $version = null;
    


    private $audio_features;

    


































    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getSid()
    {
        return $this->sid;
    }

    




    public function setSid($var)
    {
        GPBUtil::checkString($var, True);
        $this->sid = $var;

        return $this;
    }

    



    public function getType()
    {
        return $this->type;
    }

    




    public function setType($var)
    {
        GPBUtil::checkEnum($var, \Livekit\TrackType::class);
        $this->type = $var;

        return $this;
    }

    



    public function getName()
    {
        return $this->name;
    }

    




    public function setName($var)
    {
        GPBUtil::checkString($var, True);
        $this->name = $var;

        return $this;
    }

    



    public function getMuted()
    {
        return $this->muted;
    }

    




    public function setMuted($var)
    {
        GPBUtil::checkBool($var);
        $this->muted = $var;

        return $this;
    }

    






    public function getWidth()
    {
        return $this->width;
    }

    







    public function setWidth($var)
    {
        GPBUtil::checkUint32($var);
        $this->width = $var;

        return $this;
    }

    





    public function getHeight()
    {
        return $this->height;
    }

    






    public function setHeight($var)
    {
        GPBUtil::checkUint32($var);
        $this->height = $var;

        return $this;
    }

    





    public function getSimulcast()
    {
        return $this->simulcast;
    }

    






    public function setSimulcast($var)
    {
        GPBUtil::checkBool($var);
        $this->simulcast = $var;

        return $this;
    }

    





    public function getDisableDtx()
    {
        return $this->disable_dtx;
    }

    






    public function setDisableDtx($var)
    {
        GPBUtil::checkBool($var);
        $this->disable_dtx = $var;

        return $this;
    }

    





    public function getSource()
    {
        return $this->source;
    }

    






    public function setSource($var)
    {
        GPBUtil::checkEnum($var, \Livekit\TrackSource::class);
        $this->source = $var;

        return $this;
    }

    



    public function getLayers()
    {
        return $this->layers;
    }

    




    public function setLayers($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\VideoLayer::class);
        $this->layers = $arr;

        return $this;
    }

    





    public function getMimeType()
    {
        return $this->mime_type;
    }

    






    public function setMimeType($var)
    {
        GPBUtil::checkString($var, True);
        $this->mime_type = $var;

        return $this;
    }

    



    public function getMid()
    {
        return $this->mid;
    }

    




    public function setMid($var)
    {
        GPBUtil::checkString($var, True);
        $this->mid = $var;

        return $this;
    }

    



    public function getCodecs()
    {
        return $this->codecs;
    }

    




    public function setCodecs($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::MESSAGE, \Livekit\SimulcastCodecInfo::class);
        $this->codecs = $arr;

        return $this;
    }

    



    public function getStereo()
    {
        return $this->stereo;
    }

    




    public function setStereo($var)
    {
        GPBUtil::checkBool($var);
        $this->stereo = $var;

        return $this;
    }

    





    public function getDisableRed()
    {
        return $this->disable_red;
    }

    






    public function setDisableRed($var)
    {
        GPBUtil::checkBool($var);
        $this->disable_red = $var;

        return $this;
    }

    



    public function getEncryption()
    {
        return $this->encryption;
    }

    




    public function setEncryption($var)
    {
        GPBUtil::checkEnum($var, \Livekit\Encryption\Type::class);
        $this->encryption = $var;

        return $this;
    }

    



    public function getStream()
    {
        return $this->stream;
    }

    




    public function setStream($var)
    {
        GPBUtil::checkString($var, True);
        $this->stream = $var;

        return $this;
    }

    



    public function getVersion()
    {
        return $this->version;
    }

    public function hasVersion()
    {
        return isset($this->version);
    }

    public function clearVersion()
    {
        unset($this->version);
    }

    




    public function setVersion($var)
    {
        GPBUtil::checkMessage($var, \Livekit\TimedVersion::class);
        $this->version = $var;

        return $this;
    }

    



    public function getAudioFeatures()
    {
        return $this->audio_features;
    }

    




    public function setAudioFeatures($var)
    {
        $arr = GPBUtil::checkRepeatedField($var, \Google\Protobuf\Internal\GPBType::ENUM, \Livekit\AudioTrackFeature::class);
        $this->audio_features = $arr;

        return $this;
    }

}

