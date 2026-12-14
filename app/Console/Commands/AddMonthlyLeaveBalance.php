<?php

namespace App\Console\Commands;

use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AddMonthlyLeaveBalance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'leave:add-monthly';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add 1 day to annual leave balance for all active employees every month';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $currentMonth = now()->format('Y-m');

        $updatedCount = DB::transaction(function () use ($currentMonth) {
            return Employee::where('status', 'active')
                ->where(function ($query) use ($currentMonth) {
                    $query->whereNull('last_leave_accrued_month')
                        ->orWhere('last_leave_accrued_month', '<', $currentMonth);
                })
                ->update([
                    'annual_leave_balance' => DB::raw('COALESCE(annual_leave_balance, 0) + 1'),
                    'last_leave_accrued_month' => $currentMonth,
                ]);
        });

        $message = "Added 1 day of annual leave for {$currentMonth} to {$updatedCount} active employees.";
        Log::info('[leave:add-monthly] ' . $message);
        $this->info($message);

        return Command::SUCCESS;
    }
}
