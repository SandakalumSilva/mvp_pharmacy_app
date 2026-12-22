<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;


trait RecordsActivity
{

    protected function recordActivity(
        User $actor,
        string $logName,
        string $event,
        string $description,
        array $properties = [],
        ?Model $subject = null,
    ): void {
        $activity = activity($logName)
            ->causedBy($actor)
            ->event($event)
            ->withProperties($properties);

        if ($subject) {
            $activity->on($subject);
        }

        $activity->log($description);
    }
}
