<?php

namespace App\Modules\Privacy\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PruneData extends Command
{
    protected $signature = 'data:prune';

    protected $description = 'Aplica a política de retenção de dados';

    public function handle(): int
    {
        $retention = config('socialhub.retention');

        DB::table('audit_logs')->where('created_at', '<', now()->subMonths($retention['audit_months']))->delete();
        DB::table('app_notifications')->where('created_at', '<', now()->subDays($retention['notification_days']))->delete();
        DB::table('organization_invitations')->whereNull('accepted_at')->where('expires_at', '<', now()->subDays(30))->delete();
        DB::table('password_reset_tokens')->where('created_at', '<', now()->subDay())->delete();

        // Sobras de publicações interrompidas (o normal é apagar logo após o envio).
        foreach (Storage::disk('local')->files('meta-temp') as $file) {
            if (Storage::disk('local')->lastModified($file) < now()->subHours(2)->getTimestamp()) {
                Storage::disk('local')->delete($file);
            }
        }

        return self::SUCCESS;
    }
}
