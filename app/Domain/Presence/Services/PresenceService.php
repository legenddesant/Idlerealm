<?php 

namespace App\Domain\Presence\Services;

use App\Domain\Presence\ValueObjects\HeartbeatResult;
use App\Domain\Production\Services\ProductionSettlement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class  PresenceService
{
    public function __construct(
        private readonly AbsenceCalculator $calculator,
        private readonly ProductionSettlement $settlement,
    )
    {}
    
   public function heartbeat(User $user, bool $active, CarbonInterface $now): HeartbeatResult{
    return DB::transaction(function () use ($user, $active, $now){
        $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

        $absence = $this->calculator->calculate($locked->last_active_at, $now);

        $gains = $active
            ? $this->settlement->settle($locked, $absence->creditedSeconds)
            : [];
        
        $updates = ['last_seen_at' => $now];

        if($active) {
            $updates['last_active_at'] = $now;
        }

        User::whereKey($locked->id)->update($updates);

        return new HeartbeatResult($absence, $gains);
    });
   }
}