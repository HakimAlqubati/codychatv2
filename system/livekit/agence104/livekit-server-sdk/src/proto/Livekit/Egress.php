<?php
 
 

declare(strict_types=1);

namespace Livekit;






interface Egress
{
    






    public function StartRoomCompositeEgress(array $ctx, \Livekit\RoomCompositeEgressRequest $req): \Livekit\EgressInfo;

    






    public function StartWebEgress(array $ctx, \Livekit\WebEgressRequest $req): \Livekit\EgressInfo;

    






    public function StartParticipantEgress(array $ctx, \Livekit\ParticipantEgressRequest $req): \Livekit\EgressInfo;

    






    public function StartTrackCompositeEgress(array $ctx, \Livekit\TrackCompositeEgressRequest $req): \Livekit\EgressInfo;

    






    public function StartTrackEgress(array $ctx, \Livekit\TrackEgressRequest $req): \Livekit\EgressInfo;

    






    public function UpdateLayout(array $ctx, \Livekit\UpdateLayoutRequest $req): \Livekit\EgressInfo;

    






    public function UpdateStream(array $ctx, \Livekit\UpdateStreamRequest $req): \Livekit\EgressInfo;

    






    public function ListEgress(array $ctx, \Livekit\ListEgressRequest $req): \Livekit\ListEgressResponse;

    






    public function StopEgress(array $ctx, \Livekit\StopEgressRequest $req): \Livekit\EgressInfo;
}
