<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;






class ServerInfo extends \Google\Protobuf\Internal\Message
{
    


    protected $edition = 0;
    


    protected $version = '';
    


    protected $protocol = 0;
    


    protected $region = '';
    


    protected $node_id = '';
    




    protected $debug_info = '';
    


    protected $agent_protocol = 0;

    















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitModels::initOnce();
        parent::__construct($data);
    }

    



    public function getEdition()
    {
        return $this->edition;
    }

    




    public function setEdition($var)
    {
        GPBUtil::checkEnum($var, \Livekit\ServerInfo\Edition::class);
        $this->edition = $var;

        return $this;
    }

    



    public function getVersion()
    {
        return $this->version;
    }

    




    public function setVersion($var)
    {
        GPBUtil::checkString($var, True);
        $this->version = $var;

        return $this;
    }

    



    public function getProtocol()
    {
        return $this->protocol;
    }

    




    public function setProtocol($var)
    {
        GPBUtil::checkInt32($var);
        $this->protocol = $var;

        return $this;
    }

    



    public function getRegion()
    {
        return $this->region;
    }

    




    public function setRegion($var)
    {
        GPBUtil::checkString($var, True);
        $this->region = $var;

        return $this;
    }

    



    public function getNodeId()
    {
        return $this->node_id;
    }

    




    public function setNodeId($var)
    {
        GPBUtil::checkString($var, True);
        $this->node_id = $var;

        return $this;
    }

    





    public function getDebugInfo()
    {
        return $this->debug_info;
    }

    






    public function setDebugInfo($var)
    {
        GPBUtil::checkString($var, True);
        $this->debug_info = $var;

        return $this;
    }

    



    public function getAgentProtocol()
    {
        return $this->agent_protocol;
    }

    




    public function setAgentProtocol($var)
    {
        GPBUtil::checkInt32($var);
        $this->agent_protocol = $var;

        return $this;
    }

}

