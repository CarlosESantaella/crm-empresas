<?php

namespace App\Observers;

use App\Models\Phone;

class PhoneObserver
{
    public function saved(Phone $phone): void
    {
        $phone->company?->refreshStatus();
    }

    public function deleted(Phone $phone): void
    {
        $phone->company?->refreshStatus();
    }
}
