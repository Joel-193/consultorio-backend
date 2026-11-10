<?php

namespace App\Console\Commands;

use App\Models\Pregnancy;
use App\Services\PregnancyNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pregnancies:notify-without-closure')]
#[Description('Notifica al médico los embarazos en curso con más de '.Pregnancy::SEMANAS_SIN_CIERRE.' semanas desde la FUM y sin desenlace')]
class NotifyPregnanciesWithoutClosure extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PregnancyNotifier $notifier): int
    {
        $count = $notifier->notifyPregnanciesWithoutClosure();

        $this->info("Embarazos notificados: {$count}.");

        return self::SUCCESS;
    }
}
