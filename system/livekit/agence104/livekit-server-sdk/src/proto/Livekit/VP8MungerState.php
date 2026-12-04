<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class VP8MungerState extends \Google\Protobuf\Internal\Message
{
    


    protected $ext_last_picture_id = 0;
    


    protected $picture_id_used = false;
    


    protected $last_tl0_pic_idx = 0;
    


    protected $tl0_pic_idx_used = false;
    


    protected $tid_used = false;
    


    protected $last_key_idx = 0;
    


    protected $key_idx_used = false;

    














    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getExtLastPictureId()
    {
        return $this->ext_last_picture_id;
    }

    




    public function setExtLastPictureId($var)
    {
        GPBUtil::checkInt32($var);
        $this->ext_last_picture_id = $var;

        return $this;
    }

    



    public function getPictureIdUsed()
    {
        return $this->picture_id_used;
    }

    




    public function setPictureIdUsed($var)
    {
        GPBUtil::checkBool($var);
        $this->picture_id_used = $var;

        return $this;
    }

    



    public function getLastTl0PicIdx()
    {
        return $this->last_tl0_pic_idx;
    }

    




    public function setLastTl0PicIdx($var)
    {
        GPBUtil::checkUint32($var);
        $this->last_tl0_pic_idx = $var;

        return $this;
    }

    



    public function getTl0PicIdxUsed()
    {
        return $this->tl0_pic_idx_used;
    }

    




    public function setTl0PicIdxUsed($var)
    {
        GPBUtil::checkBool($var);
        $this->tl0_pic_idx_used = $var;

        return $this;
    }

    



    public function getTidUsed()
    {
        return $this->tid_used;
    }

    




    public function setTidUsed($var)
    {
        GPBUtil::checkBool($var);
        $this->tid_used = $var;

        return $this;
    }

    



    public function getLastKeyIdx()
    {
        return $this->last_key_idx;
    }

    




    public function setLastKeyIdx($var)
    {
        GPBUtil::checkUint32($var);
        $this->last_key_idx = $var;

        return $this;
    }

    



    public function getKeyIdxUsed()
    {
        return $this->key_idx_used;
    }

    




    public function setKeyIdxUsed($var)
    {
        GPBUtil::checkBool($var);
        $this->key_idx_used = $var;

        return $this;
    }

}

