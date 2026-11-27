<?php

namespace App\Console\Commands;

use App\Services\PmScheduleService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GeneratePmWorkOrdersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pm:generate-work-orders {--date= : Target inspection date (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate preventive maintenance work orders from active PM schedules based on interval and idempotency';

    /**
     * Execute the console command.
     */
    public function handle(PmScheduleService $pmScheduleService): int
    {
        $dateStr = $this->option('date');
        $targetDate = $dateStr ? Carbon::parse($dateStr) : Carbon::today();

        $this->info("Scanning active PM schedules for target date: {$targetDate->toDateString()}...");

        $created = $pmScheduleService->generateDueWorkOrders($targetDate);

        $this->info(sprintf('Successfully generated %d PM Work Order(s).', count($created)));

        foreach ($created as $wo) {
            $this->line(sprintf(' - [%s] %s (Asset: %s)', $wo->wo_number, $wo->title, $wo->asset?->asset_tag ?? 'N/A'));
        }

        return Command::SUCCESS;
    }
}
