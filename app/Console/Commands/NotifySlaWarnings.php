<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/**
 * Sends SLA "at risk" / "overdue" notifications (scheduled every 15 min
 * in routes/console.php). Each ticket is notified at most once per
 * status — an existing sla.* notification for the ticket blocks a repeat.
 */
class NotifySlaWarnings extends Command
{
    protected $signature = 'sla:notify';

    protected $description = 'Notify PIC/admin/Kepala Desa about at-risk and overdue SLA tickets';

    public function handle(): int
    {
        $sent = 0;

        foreach (['overdue' => 'slaOverdue', 'at_risk' => 'slaAtRisk'] as $status => $scope) {
            $alreadyNotified = Notification::where('type', "sla.{$status}")
                ->whereNotNull('ticket_id')
                ->distinct()
                ->pluck('ticket_id');

            Ticket::with('mlPrediction')
                ->{$scope}()
                ->whereNotIn('id', $alreadyNotified)
                ->each(function (Ticket $ticket) use ($status, &$sent) {
                    NotificationService::onSlaWarning($ticket, $status);
                    $sent++;
                });
        }

        $this->info("SLA notifications sent for {$sent} ticket(s).");

        return self::SUCCESS;
    }
}
