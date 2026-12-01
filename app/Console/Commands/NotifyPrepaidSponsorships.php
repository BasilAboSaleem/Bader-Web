<?php

namespace App\Console\Commands;

use App\Support\PrepaidSponsorshipNotices;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sponsorships:notify-prepaid-end')]
#[Description('Open in-app notices for prepaid sponsorships that end within 14 days')]
class NotifyPrepaidSponsorships extends Command
{
    public function handle(): int
    {
        $unread = PrepaidSponsorshipNotices::sync();

        $this->info("Prepaid sponsorship notices synced. Unread: {$unread}.");

        return self::SUCCESS;
    }
}
