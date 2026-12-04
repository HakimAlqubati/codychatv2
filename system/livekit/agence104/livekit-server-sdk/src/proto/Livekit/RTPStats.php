<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RTPStats extends \Google\Protobuf\Internal\Message
{
    


    protected $start_time = null;
    


    protected $end_time = null;
    


    protected $duration = 0.0;
    


    protected $packets = 0;
    


    protected $packet_rate = 0.0;
    


    protected $bytes = 0;
    


    protected $header_bytes = 0;
    


    protected $bitrate = 0.0;
    


    protected $packets_lost = 0;
    


    protected $packet_loss_rate = 0.0;
    


    protected $packet_loss_percentage = 0.0;
    


    protected $packets_duplicate = 0;
    


    protected $packet_duplicate_rate = 0.0;
    


    protected $bytes_duplicate = 0;
    


    protected $header_bytes_duplicate = 0;
    


    protected $bitrate_duplicate = 0.0;
    


    protected $packets_padding = 0;
    


    protected $packet_padding_rate = 0.0;
    


    protected $bytes_padding = 0;
    


    protected $header_bytes_padding = 0;
    


    protected $bitrate_padding = 0.0;
    


    protected $packets_out_of_order = 0;
    


    protected $frames = 0;
    


    protected $frame_rate = 0.0;
    


    protected $jitter_current = 0.0;
    


    protected $jitter_max = 0.0;
    


    private $gap_histogram;
    


    protected $nacks = 0;
    


    protected $nack_acks = 0;
    


    protected $nack_misses = 0;
    


    protected $nack_repeated = 0;
    


    protected $plis = 0;
    


    protected $last_pli = null;
    


    protected $firs = 0;
    


    protected $last_fir = null;
    


    protected $rtt_current = 0;
    


    protected $rtt_max = 0;
    


    protected $key_frames = 0;
    


    protected $last_key_frame = null;
    


    protected $layer_lock_plis = 0;
    


    protected $last_layer_lock_pli = null;
    


    protected $packet_drift = null;
    


    protected $report_drift = null;
    




    protected $rebased_report_drift = null;

    




















































    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getStartTime()
    {
        return $this->start_time;
    }

    public function hasStartTime()
    {
        return isset($this->start_time);
    }

    public function clearStartTime()
    {
        unset($this->start_time);
    }

    




    public function setStartTime($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->start_time = $var;

        return $this;
    }

    



    public function getEndTime()
    {
        return $this->end_time;
    }

    public function hasEndTime()
    {
        return isset($this->end_time);
    }

    public function clearEndTime()
    {
        unset($this->end_time);
    }

    




    public function setEndTime($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->end_time = $var;

        return $this;
    }

    



    public function getDuration()
    {
        return $this->duration;
    }

    




    public function setDuration($var)
    {
        GPBUtil::checkDouble($var);
        $this->duration = $var;

        return $this;
    }

    



    public function getPackets()
    {
        return $this->packets;
    }

    




    public function setPackets($var)
    {
        GPBUtil::checkUint32($var);
        $this->packets = $var;

        return $this;
    }

    



    public function getPacketRate()
    {
        return $this->packet_rate;
    }

    




    public function setPacketRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->packet_rate = $var;

        return $this;
    }

    



    public function getBytes()
    {
        return $this->bytes;
    }

    




    public function setBytes($var)
    {
        GPBUtil::checkUint64($var);
        $this->bytes = $var;

        return $this;
    }

    



    public function getHeaderBytes()
    {
        return $this->header_bytes;
    }

    




    public function setHeaderBytes($var)
    {
        GPBUtil::checkUint64($var);
        $this->header_bytes = $var;

        return $this;
    }

    



    public function getBitrate()
    {
        return $this->bitrate;
    }

    




    public function setBitrate($var)
    {
        GPBUtil::checkDouble($var);
        $this->bitrate = $var;

        return $this;
    }

    



    public function getPacketsLost()
    {
        return $this->packets_lost;
    }

    




    public function setPacketsLost($var)
    {
        GPBUtil::checkUint32($var);
        $this->packets_lost = $var;

        return $this;
    }

    



    public function getPacketLossRate()
    {
        return $this->packet_loss_rate;
    }

    




    public function setPacketLossRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->packet_loss_rate = $var;

        return $this;
    }

    



    public function getPacketLossPercentage()
    {
        return $this->packet_loss_percentage;
    }

    




    public function setPacketLossPercentage($var)
    {
        GPBUtil::checkFloat($var);
        $this->packet_loss_percentage = $var;

        return $this;
    }

    



    public function getPacketsDuplicate()
    {
        return $this->packets_duplicate;
    }

    




    public function setPacketsDuplicate($var)
    {
        GPBUtil::checkUint32($var);
        $this->packets_duplicate = $var;

        return $this;
    }

    



    public function getPacketDuplicateRate()
    {
        return $this->packet_duplicate_rate;
    }

    




    public function setPacketDuplicateRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->packet_duplicate_rate = $var;

        return $this;
    }

    



    public function getBytesDuplicate()
    {
        return $this->bytes_duplicate;
    }

    




    public function setBytesDuplicate($var)
    {
        GPBUtil::checkUint64($var);
        $this->bytes_duplicate = $var;

        return $this;
    }

    



    public function getHeaderBytesDuplicate()
    {
        return $this->header_bytes_duplicate;
    }

    




    public function setHeaderBytesDuplicate($var)
    {
        GPBUtil::checkUint64($var);
        $this->header_bytes_duplicate = $var;

        return $this;
    }

    



    public function getBitrateDuplicate()
    {
        return $this->bitrate_duplicate;
    }

    




    public function setBitrateDuplicate($var)
    {
        GPBUtil::checkDouble($var);
        $this->bitrate_duplicate = $var;

        return $this;
    }

    



    public function getPacketsPadding()
    {
        return $this->packets_padding;
    }

    




    public function setPacketsPadding($var)
    {
        GPBUtil::checkUint32($var);
        $this->packets_padding = $var;

        return $this;
    }

    



    public function getPacketPaddingRate()
    {
        return $this->packet_padding_rate;
    }

    




    public function setPacketPaddingRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->packet_padding_rate = $var;

        return $this;
    }

    



    public function getBytesPadding()
    {
        return $this->bytes_padding;
    }

    




    public function setBytesPadding($var)
    {
        GPBUtil::checkUint64($var);
        $this->bytes_padding = $var;

        return $this;
    }

    



    public function getHeaderBytesPadding()
    {
        return $this->header_bytes_padding;
    }

    




    public function setHeaderBytesPadding($var)
    {
        GPBUtil::checkUint64($var);
        $this->header_bytes_padding = $var;

        return $this;
    }

    



    public function getBitratePadding()
    {
        return $this->bitrate_padding;
    }

    




    public function setBitratePadding($var)
    {
        GPBUtil::checkDouble($var);
        $this->bitrate_padding = $var;

        return $this;
    }

    



    public function getPacketsOutOfOrder()
    {
        return $this->packets_out_of_order;
    }

    




    public function setPacketsOutOfOrder($var)
    {
        GPBUtil::checkUint32($var);
        $this->packets_out_of_order = $var;

        return $this;
    }

    



    public function getFrames()
    {
        return $this->frames;
    }

    




    public function setFrames($var)
    {
        GPBUtil::checkUint32($var);
        $this->frames = $var;

        return $this;
    }

    



    public function getFrameRate()
    {
        return $this->frame_rate;
    }

    




    public function setFrameRate($var)
    {
        GPBUtil::checkDouble($var);
        $this->frame_rate = $var;

        return $this;
    }

    



    public function getJitterCurrent()
    {
        return $this->jitter_current;
    }

    




    public function setJitterCurrent($var)
    {
        GPBUtil::checkDouble($var);
        $this->jitter_current = $var;

        return $this;
    }

    



    public function getJitterMax()
    {
        return $this->jitter_max;
    }

    




    public function setJitterMax($var)
    {
        GPBUtil::checkDouble($var);
        $this->jitter_max = $var;

        return $this;
    }

    



    public function getGapHistogram()
    {
        return $this->gap_histogram;
    }

    




    public function setGapHistogram($var)
    {
        $arr = GPBUtil::checkMapField($var, \Google\Protobuf\Internal\GPBType::INT32, \Google\Protobuf\Internal\GPBType::UINT32);
        $this->gap_histogram = $arr;

        return $this;
    }

    



    public function getNacks()
    {
        return $this->nacks;
    }

    




    public function setNacks($var)
    {
        GPBUtil::checkUint32($var);
        $this->nacks = $var;

        return $this;
    }

    



    public function getNackAcks()
    {
        return $this->nack_acks;
    }

    




    public function setNackAcks($var)
    {
        GPBUtil::checkUint32($var);
        $this->nack_acks = $var;

        return $this;
    }

    



    public function getNackMisses()
    {
        return $this->nack_misses;
    }

    




    public function setNackMisses($var)
    {
        GPBUtil::checkUint32($var);
        $this->nack_misses = $var;

        return $this;
    }

    



    public function getNackRepeated()
    {
        return $this->nack_repeated;
    }

    




    public function setNackRepeated($var)
    {
        GPBUtil::checkUint32($var);
        $this->nack_repeated = $var;

        return $this;
    }

    



    public function getPlis()
    {
        return $this->plis;
    }

    




    public function setPlis($var)
    {
        GPBUtil::checkUint32($var);
        $this->plis = $var;

        return $this;
    }

    



    public function getLastPli()
    {
        return $this->last_pli;
    }

    public function hasLastPli()
    {
        return isset($this->last_pli);
    }

    public function clearLastPli()
    {
        unset($this->last_pli);
    }

    




    public function setLastPli($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->last_pli = $var;

        return $this;
    }

    



    public function getFirs()
    {
        return $this->firs;
    }

    




    public function setFirs($var)
    {
        GPBUtil::checkUint32($var);
        $this->firs = $var;

        return $this;
    }

    



    public function getLastFir()
    {
        return $this->last_fir;
    }

    public function hasLastFir()
    {
        return isset($this->last_fir);
    }

    public function clearLastFir()
    {
        unset($this->last_fir);
    }

    




    public function setLastFir($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->last_fir = $var;

        return $this;
    }

    



    public function getRttCurrent()
    {
        return $this->rtt_current;
    }

    




    public function setRttCurrent($var)
    {
        GPBUtil::checkUint32($var);
        $this->rtt_current = $var;

        return $this;
    }

    



    public function getRttMax()
    {
        return $this->rtt_max;
    }

    




    public function setRttMax($var)
    {
        GPBUtil::checkUint32($var);
        $this->rtt_max = $var;

        return $this;
    }

    



    public function getKeyFrames()
    {
        return $this->key_frames;
    }

    




    public function setKeyFrames($var)
    {
        GPBUtil::checkUint32($var);
        $this->key_frames = $var;

        return $this;
    }

    



    public function getLastKeyFrame()
    {
        return $this->last_key_frame;
    }

    public function hasLastKeyFrame()
    {
        return isset($this->last_key_frame);
    }

    public function clearLastKeyFrame()
    {
        unset($this->last_key_frame);
    }

    




    public function setLastKeyFrame($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->last_key_frame = $var;

        return $this;
    }

    



    public function getLayerLockPlis()
    {
        return $this->layer_lock_plis;
    }

    




    public function setLayerLockPlis($var)
    {
        GPBUtil::checkUint32($var);
        $this->layer_lock_plis = $var;

        return $this;
    }

    



    public function getLastLayerLockPli()
    {
        return $this->last_layer_lock_pli;
    }

    public function hasLastLayerLockPli()
    {
        return isset($this->last_layer_lock_pli);
    }

    public function clearLastLayerLockPli()
    {
        unset($this->last_layer_lock_pli);
    }

    




    public function setLastLayerLockPli($var)
    {
        GPBUtil::checkMessage($var, \Google\Protobuf\Timestamp::class);
        $this->last_layer_lock_pli = $var;

        return $this;
    }

    



    public function getPacketDrift()
    {
        return $this->packet_drift;
    }

    public function hasPacketDrift()
    {
        return isset($this->packet_drift);
    }

    public function clearPacketDrift()
    {
        unset($this->packet_drift);
    }

    




    public function setPacketDrift($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RTPDrift::class);
        $this->packet_drift = $var;

        return $this;
    }

    



    public function getReportDrift()
    {
        return $this->report_drift;
    }

    public function hasReportDrift()
    {
        return isset($this->report_drift);
    }

    public function clearReportDrift()
    {
        unset($this->report_drift);
    }

    




    public function setReportDrift($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RTPDrift::class);
        $this->report_drift = $var;

        return $this;
    }

    





    public function getRebasedReportDrift()
    {
        return $this->rebased_report_drift;
    }

    public function hasRebasedReportDrift()
    {
        return isset($this->rebased_report_drift);
    }

    public function clearRebasedReportDrift()
    {
        unset($this->rebased_report_drift);
    }

    






    public function setRebasedReportDrift($var)
    {
        GPBUtil::checkMessage($var, \Livekit\RTPDrift::class);
        $this->rebased_report_drift = $var;

        return $this;
    }

}

