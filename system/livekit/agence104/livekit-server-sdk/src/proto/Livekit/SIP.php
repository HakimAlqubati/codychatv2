<?php
 
 

declare(strict_types=1);

namespace Livekit;






interface SIP
{
    






    public function CreateSIPTrunk(array $ctx, \Livekit\CreateSIPTrunkRequest $req): \Livekit\SIPTrunkInfo;

    






    public function ListSIPTrunk(array $ctx, \Livekit\ListSIPTrunkRequest $req): \Livekit\ListSIPTrunkResponse;

    






    public function CreateSIPInboundTrunk(array $ctx, \Livekit\CreateSIPInboundTrunkRequest $req): \Livekit\SIPInboundTrunkInfo;

    






    public function CreateSIPOutboundTrunk(array $ctx, \Livekit\CreateSIPOutboundTrunkRequest $req): \Livekit\SIPOutboundTrunkInfo;

    






    public function ListSIPInboundTrunk(array $ctx, \Livekit\ListSIPInboundTrunkRequest $req): \Livekit\ListSIPInboundTrunkResponse;

    






    public function ListSIPOutboundTrunk(array $ctx, \Livekit\ListSIPOutboundTrunkRequest $req): \Livekit\ListSIPOutboundTrunkResponse;

    






    public function DeleteSIPTrunk(array $ctx, \Livekit\DeleteSIPTrunkRequest $req): \Livekit\SIPTrunkInfo;

    






    public function CreateSIPDispatchRule(array $ctx, \Livekit\CreateSIPDispatchRuleRequest $req): \Livekit\SIPDispatchRuleInfo;

    






    public function ListSIPDispatchRule(array $ctx, \Livekit\ListSIPDispatchRuleRequest $req): \Livekit\ListSIPDispatchRuleResponse;

    






    public function DeleteSIPDispatchRule(array $ctx, \Livekit\DeleteSIPDispatchRuleRequest $req): \Livekit\SIPDispatchRuleInfo;

    






    public function CreateSIPParticipant(array $ctx, \Livekit\CreateSIPParticipantRequest $req): \Livekit\SIPParticipantInfo;
}
