<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\PatientCaregiver;
use App\Models\Enrolment;
use Carbon\Carbon;

class ReleaseExpiredCaregivers extends Command
{
    protected $signature = 'caregivers:release-expired';

    protected $description = 'Release caregivers whose patient assignment end date is today';

    public function handle()
    {
        $today = Carbon::today('Asia/Kolkata')->toDateString();

        try {

            DB::transaction(function () use ($today) {

                // Get caregivers whose assignment ends today
                $caregiverIds = PatientCaregiver::whereDate(
                    'end_date',
                    $today
                )
                    ->distinct()
                    ->pluck('caregiver_id');

                if ($caregiverIds->isEmpty()) {
                    $this->info('No expired caregiver assignments found.');

                    return;
                }

                // Release caregivers
                $updated = Enrolment::whereIn('id', $caregiverIds)
                    ->update([
                        'is_engaged' => 0
                    ]);

                Log::info('Daily caregiver release completed', [
                    'date' => $today,
                    'caregiver_ids' => $caregiverIds->toArray(),
                    'updated_count' => $updated
                ]);

                $this->info("Released {$updated} caregivers successfully.");
            });
        } catch (\Throwable $e) {

            Log::error('Daily caregiver release failed', [
                'date' => $today,
                'error' => $e->getMessage()
            ]);

            $this->error($e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
