<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('clinic.{clinicId}.agenda', function (User $user, int $clinicId): bool {
    return $user->belongsToClinic($clinicId);
});

Broadcast::channel('clinic.{clinicId}.doctor.{doctorId}', function (User $user, int $clinicId, int $doctorId): bool {
    return $user->id === $doctorId && $user->belongsToClinic($clinicId);
});
