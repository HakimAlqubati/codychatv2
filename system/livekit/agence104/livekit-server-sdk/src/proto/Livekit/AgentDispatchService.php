<?php
 
 

declare(strict_types=1);

namespace Livekit;






interface AgentDispatchService
{
    






    public function CreateDispatch(array $ctx, \Livekit\CreateAgentDispatchRequest $req): \Livekit\AgentDispatch;

    






    public function DeleteDispatch(array $ctx, \Livekit\DeleteAgentDispatchRequest $req): \Livekit\AgentDispatch;

    






    public function ListDispatch(array $ctx, \Livekit\ListAgentDispatchRequest $req): \Livekit\ListAgentDispatchResponse;
}
