<?php

declare(strict_types=1);

namespace Modules\Leave\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Leave\Actions\SyncHolidaysFromApi;

final class SyncHolidaysCommand extends Command
{
    protected $signature = 'leave:sync-holidays {--year= : Tahun kalender yang disinkronkan}';

    protected $description = 'Sync holidays from the external libur API into the local calendar.';

    public function handle(SyncHolidaysFromApi $sync): int
    {
        $yearOption = $this->option('year');

        if (is_string($yearOption) && $yearOption !== '' && ! ctype_digit($yearOption)) {
            $this->error('Year must be a number.');

            return self::FAILURE;
        }

        $year = is_string($yearOption) && $yearOption !== ''
            ? (int) $yearOption
            : CarbonImmutable::today((string) config('app.display_timezone'))->year;

        $synced = $sync->handle($year);

        $this->info(sprintf('Synced %d holiday entr%s for %d.', $synced, $synced === 1 ? 'y' : 'ies', $year));

        return self::SUCCESS;
    }
}
