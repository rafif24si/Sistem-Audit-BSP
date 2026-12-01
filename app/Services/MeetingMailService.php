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
     *
     * @param  array<int, string>  $changedFields
     */
    public static function dispatchMeetingEmails(Meeting $meeting, string $type = 'invitation', array $changedFields = []): bool
    {
        $meetingId = $meeting->id;
        $normalizedType = $type === 'updated' ? 'updated' : 'invitation';
        $cleanChanges = self::sanitizeChangedFields($changedFields);

        if (app()->runningUnitTests()) {
            return self::sendSynchronously($meetingId, $normalizedType, $cleanChanges) > 0;
        }

        if (self::spawnBackgroundArtisan($meetingId, $normalizedType, $cleanChanges)) {
            return true;
        }

        // Safe fallback if spawning background CLI is disabled on the host
        dispatch(static function () use ($meetingId, $normalizedType, $cleanChanges): void {
            self::sendSynchronously($meetingId, $normalizedType, $cleanChanges);
        })->afterResponse();

        return false;
    }

    /**
     * Send meeting emails to all synced attendees (executed in background CLI).
     *
     * @param  array<int, string>  $changedFields
     */
    public static function sendSynchronously(int $meetingId, string $type = 'invitation', array $changedFields = []): int
    {
        $meeting = Meeting::with('attendances')->find($meetingId);
        if (! $meeting || $meeting->attendances->isEmpty()) {
            return 0;
        }

        $isRevision = $type === 'updated';
        $cleanChanges = self::sanitizeChangedFields($changedFields);
        $sentCount = 0;

        foreach ($meeting->attendances as $attendance) {
            if (empty($attendance->email) || ! filter_var($attendance->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                $mailable = $isRevision
                    ? new MeetingUpdatedMail($meeting, $attendance, $cleanChanges)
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
     *
     * @param  array<int, string>  $changedFields
     */
    private static function spawnBackgroundArtisan(int $meetingId, string $type, array $changedFields = []): bool
    {
        $phpCli = self::resolvePhpCliBinary();
        $artisan = base_path('artisan');

        if (! $phpCli || ! is_file($artisan)) {
            return false;
        }

        $changesArg = implode(',', $changedFields);

        try {
            if (PHP_OS_FAMILY === 'Windows') {
                // Launch truly detached background PHP CLI via cmd start /B (~30ms, non-blocking)
                $safePhp = str_replace('"', '', $phpCli);
                $safeArtisan = str_replace('"', '', $artisan);
                $safeType = $type === 'updated' ? 'updated' : 'invitation';
                $command = sprintf(
                    'start /B "" "%s" "%s" meetings:send-emails %d --type=%s --changes=%s > NUL 2>&1',
                    $safePhp,
                    $safeArtisan,
                    $meetingId,
                    $safeType,
                    $changesArg
                );

                $handle = @popen($command, 'r');
                if (is_resource($handle)) {
                    pclose($handle);
                    return true;
                }

                return false;
            }

            $command = sprintf(
                '%s %s meetings:send-emails %d --type=%s --changes=%s > /dev/null 2>&1 &',
                escapeshellarg($phpCli),
                escapeshellarg($artisan),
                $meetingId,
                escapeshellarg($type),
                escapeshellarg($changesArg)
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
     * Allow only known safe change keys.
     *
     * @param  array<int, string>  $changedFields
     * @return array<int, string>
     */
    private static function sanitizeChangedFields(array $changedFields): array
    {
        $allowed = ['title', 'meeting_type', 'confidentiality', 'status', 'date', 'time', 'mode', 'location', 'discussion', 'attachment'];

        return array_values(array_unique(array_filter(
            $changedFields,
            static fn ($key) => is_string($key) && in_array($key, $allowed, true)
        )));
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
