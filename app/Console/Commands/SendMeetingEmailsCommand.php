<?php

namespace App\Console\Commands;

use App\Services\MeetingMailService;
use Illuminate\Console\Command;

class SendMeetingEmailsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meetings:send-emails {meeting : ID agenda rapat} {--type=invitation : invitation atau updated}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengirim email undangan atau revisi jadwal rapat beserta lampiran dan tombol RSVP di background.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $meetingId = (int) $this->argument('meeting');
        $type = (string) $this->option('type');

        $sentCount = MeetingMailService::sendSynchronously($meetingId, $type);
        $this->info("Berhasil mengirim {$sentCount} email rapat #{$meetingId} ({$type}).");

        return self::SUCCESS;
    }
}
