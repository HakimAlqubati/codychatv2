<?php
 
 

namespace Livekit;

use Google\Protobuf\Internal\GPBType;
use Google\Protobuf\Internal\RepeatedField;
use Google\Protobuf\Internal\GPBUtil;




class RegisterWorkerRequest extends \Google\Protobuf\Internal\Message
{
    


    protected $type = 0;
    


    protected $agent_name = '';
    




    protected $version = '';
    




    protected $ping_interval = 0;
    


    protected $namespace = null;
    


    protected $allowed_permissions = null;

    















    public function __construct($data = NULL) {
        \GPBMetadata\LivekitAgent::initOnce();
        parent::__construct($data);
    }

    



    public function getType()
    {
        return $this->type;
    }

    




    public function setType($var)
    {
        GPBUtil::checkEnum($var, \Livekit\JobType::class);
        $this->type = $var;

        return $this;
    }

    



    public function getAgentName()
    {
        return $this->agent_name;
    }

    




    public function setAgentName($var)
    {
        GPBUtil::checkString($var, True);
        $this->agent_name = $var;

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

    





    public function getPingInterval()
    {
        return $this->ping_interval;
    }

    






    public function setPingInterval($var)
    {
        GPBUtil::checkUint32($var);
        $this->ping_interval = $var;

        return $this;
    }

    



    public function getNamespace()
    {
        return isset($this->namespace) ? $this->namespace : '';
    }

    public function hasNamespace()
    {
        return isset($this->namespace);
    }

    public function clearNamespace()
    {
        unset($this->namespace);
    }

    




    public function setNamespace($var)
    {
        GPBUtil::checkString($var, True);
        $this->namespace = $var;

        return $this;
    }

    



    public function getAllowedPermissions()
    {
        return $this->allowed_permissions;
    }

    public function hasAllowedPermissions()
    {
        return isset($this->allowed_permissions);
    }

    public function clearAllowedPermissions()
    {
        unset($this->allowed_permissions);
    }

    




    public function setAllowedPermissions($var)
    {
        GPBUtil::checkMessage($var, \Livekit\ParticipantPermission::class);
        $this->allowed_permissions = $var;

        return $this;
    }

}

