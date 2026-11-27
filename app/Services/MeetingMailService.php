<?php

namespace App\Services;

use App\Mail\MeetingInvitationMail;
use App\Mail\MeetingUpdatedMail;
use App\Models\Meeting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MeetingMailService
{
    /**
     * Dispatch meeting invitation or revision emails asynchronously so the HTTP
     * response returns immediately without waiting for SMTP handshakes.
     */
    public static function dispatchMeetingEmails(Meeting $meeting, string $type = 'invitation'): bool
    {
        $meetingId = $meeting->id;
        $normalizedType = $type === 'updated' ? 'updated' : 'invitation';

        if (self::spawnBackgroundArtisan($meetingId, $normalizedType)) {
            return true;
        }

        // Safe fallback if spawning background CLI is disabled on the host
        dispatch(static function () use ($meetingId, $normalizedType): void {
            self::sendSynchronously($meetingId, $normalizedType);
        })->afterResponse();

        return false;
    }

    /**
     * Send meeting emails to all synced attendees (executed in background CLI).
     */
    public static function sendSynchronously(int $meetingId, string $type = 'invitation'): int
    {
        $meeting = Meeting::with('attendances')->find($meetingId);
        if (! $meeting || $meeting->attendances->isEmpty()) {
            return 0;
        }

        $isRevision = $type === 'updated';
        $sentCount = 0;

        foreach ($meeting->attendances as $attendance) {
            if (empty($attendance->email) || ! filter_var($attendance->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                $mailable = $isRevision
                    ? new MeetingUpdatedMail($meeting, $attendance)
                    : new MeetingInvitationMail($meeting, $attendance);

                Mail::to($attendance->email)->send($mailable);
                $sentCount++;
            } catch (\Throwable $e) {
                $label = $isRevision ? 'email revisi jadwal rapat' : 'notifikasi email undangan rapat';
                Log::warning("Gagal mengirim {$label} #{$meeting->id} ke {$attendance->email}: " . $e->getMessage());
            }
        }

        return $sentCount;
    }

    /**
     * Spawn a truly detached background PHP CLI process to run the mail command.
     */
    private static function spawnBackgroundArtisan(int $meetingId, string $type): bool
    {
        $phpCli = self::resolvePhpCliBinary();
        $artisan = base_path('artisan');

        if (! $phpCli || ! is_file($artisan)) {
            return false;
        }

        try {
            if (PHP_OS_FAMILY === 'Windows') {
                // Launch truly detached background PHP CLI via cmd start /B (~30ms, non-blocking)
                $safePhp = str_replace('"', '', $phpCli);
                $safeArtisan = str_replace('"', '', $artisan);
                $safeType = $type === 'updated' ? 'updated' : 'invitation';
                $command = sprintf(
                    'start /B "" "%s" "%s" meetings:send-emails %d --type=%s > NUL 2>&1',
                    $safePhp,
                    $safeArtisan,
                    $meetingId,
                    $safeType
                );

                $handle = @popen($command, 'r');
                if (is_resource($handle)) {
                    pclose($handle);
                    return true;
                }

                return false;
            }

            $command = sprintf(
                '%s %s meetings:send-emails %d --type=%s > /dev/null 2>&1 &',
                escapeshellarg($phpCli),
                escapeshellarg($artisan),
                $meetingId,
                escapeshellarg($type)
            );

            $handle = @popen($command, 'r');
            if (is_resource($handle)) {
                pclose($handle);
                return true;
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal meluncurkan proses background email rapat: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Resolve the actual PHP CLI binary path (safe under Laragon Apache mod_php & CLI).
     */
    private static function resolvePhpCliBinary(): ?string
    {
        $ext = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';

        // 1. Check PHP_BINARY if it is actually the php CLI binary (not httpd.exe / php-cgi.exe)
        if (defined('PHP_BINARY') && is_file(PHP_BINARY)) {
            $base = strtolower(basename(PHP_BINARY));
            if ($base === 'php' . $ext) {
                return PHP_BINARY;
            }
        }

        // 2. Check alongside loaded php.ini (reliable in Laragon Apache mod_php)
        $iniFile = php_ini_loaded_file();
        if (is_string($iniFile) && $iniFile !== '') {
            $candidate = dirname($iniFile) . DIRECTORY_SEPARATOR . 'php' . $ext;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        // 3. Check PHP_BINDIR
        if (defined('PHP_BINDIR')) {
            $candidate = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php' . $ext;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
