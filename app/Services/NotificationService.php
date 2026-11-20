<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\Meeting;
use App\Models\User;
use App\Notifications\GeneralSystemNotification;
use Carbon\Carbon;

class NotificationService
{
    /**
     * Synchronize actionable item notifications for a given user.
     */
    public static function syncActionableNotifications(User $user): void
    {
        $canApproveOrDispose = in_array($user->role, ['super_admin', 'manager_spi']) || $user->is_pjs_active;

        // 1. Pending Approvals for Outgoing Letters
        if ($canApproveOrDispose) {
            $pendingLetters = Letter::where('direction', 'outgoing')
                ->where('approval_status', 'pending_approval')
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingLetters as $letter) {
                if (! self::hasNotification($user, 'letter_approval', (string) $letter->id)) {
                    $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');
                    $user->notify(new GeneralSystemNotification([
                        'title' => 'Persetujuan Surat Keluar',
                        'message' => "Surat {$letter->letter_number} ({$letter->subject}) menunggu persetujuan Anda.",
                        'url' => $url,
                        'type' => 'approval',
                        'reference_type' => 'letter_approval',
                        'reference_id' => (string) $letter->id,
                    ]));
                }
            }

            // 2. Pending Dispositions for Incoming Letters
            $pendingDispositions = Letter::where('direction', 'incoming')
                ->doesntHave('dispositions')
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingDispositions as $letter) {
                if (! self::hasNotification($user, 'letter_disposition', (string) $letter->id)) {
                    $user->notify(new GeneralSystemNotification([
                        'title' => 'Disposisi Surat Masuk',
                        'message' => "Surat {$letter->letter_number} dari {$letter->sender} belum diberi lembar arahan disposisi.",
                        'url' => route('dispositions.index'),
                        'type' => 'disposition',
                        'reference_type' => 'letter_disposition',
                        'reference_id' => (string) $letter->id,
                    ]));
                }
            }
        }

        // 3. Pending Follow-Up for External Letters (Hanya surat yang sudah disetujui / sah atau surat masuk)
        $followupQuery = Letter::where('scope', 'external')
            ->whereIn('followup_status', ['pending', 'in_progress'])
            ->where(function ($q) {
                $q->where('direction', 'incoming')
                  ->orWhere('approval_status', 'approved');
            });

        if ($user->role === 'auditee') {
            if ($user->department_id) {
                $followupQuery->where('recipient_department_id', $user->department_id);
            } else {
                $followupQuery->whereRaw('1 = 0');
            }
        }

        $pendingFollowups = $followupQuery->latest('letter_date')->take(3)->get();
        foreach ($pendingFollowups as $letter) {
            if (! self::hasNotification($user, 'letter_followup', (string) $letter->id)) {
                $user->notify(new GeneralSystemNotification([
                    'title' => 'Tindak Lanjut Audit Eksternal',
                    'message' => "Tindak lanjut rekomendasi surat {$letter->letter_number}: {$letter->subject}",
                    'url' => route('letters.external'),
                    'type' => 'followup',
                    'reference_type' => 'letter_followup',
                    'reference_id' => (string) $letter->id,
                ]));
            }
        }

        // 4. Upcoming Meetings
        $today = Carbon::today()->toDateString();
        $meetings = Meeting::where('meeting_date_start', '>=', $today)
            ->latest('meeting_date_start')
            ->take(5)
            ->get();

        foreach ($meetings as $meeting) {
            $isInvited = is_array($meeting->invitees) && in_array($user->email, $meeting->invitees);
            $isCreatorOrAdmin = in_array($user->role, ['super_admin', 'manager_spi']) || $meeting->created_by === $user->id;

            if ($isInvited || $isCreatorOrAdmin) {
                if (! self::hasNotification($user, 'meeting', (string) $meeting->id)) {
                    $formattedDate = Carbon::parse($meeting->meeting_date_start)->translatedFormat('d M Y');
                    $user->notify(new GeneralSystemNotification([
                        'title' => 'Jadwal Rapat: ' . $meeting->title,
                        'message' => "Rapat {$meeting->meeting_type} ({$meeting->meeting_mode}) dijadwalkan pada {$formattedDate}.",
                        'url' => route('meetings.index'),
                        'type' => 'meeting',
                        'reference_type' => 'meeting',
                        'reference_id' => (string) $meeting->id,
                    ]));
                }
            }
        }
    }

    /**
     * Notify Manager SPI & Super Admin when an auditor revises and resubmits a rejected letter.
     */
    public static function notifyResubmittedLetter(Letter $letter): void
    {
        $today = Carbon::today()->toDateString();
        $managers = User::whereIn('role', ['manager_spi', 'super_admin'])
            ->orWhere(function ($q) use ($today) {
                $q->where('is_pjs', true)
                    ->where('pjs_role', 'manager_spi')
                    ->where('pjs_start_date', '<=', $today)
                    ->where('pjs_end_date', '>=', $today);
            })
            ->get();

        $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');

        foreach ($managers as $mgr) {
            // Hapus notifikasi approval lama untuk surat ini agar notifikasi baru masuk sebagai notifikasi segar/unread
            $mgr->notifications()
                ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
                ->where('data', 'like', '%"reference_type":"letter_approval"%')
                ->delete();

            $mgr->notify(new GeneralSystemNotification([
                'title' => 'Revisi Surat Keluar Diajukan Kembali',
                'message' => "Surat {$letter->letter_number} ({$letter->subject}) telah direvisi oleh Auditor dan diajukan kembali untuk persetujuan Anda.",
                'url' => $url,
                'type' => 'approval',
                'reference_type' => 'letter_approval',
                'reference_id' => (string) $letter->id,
            ]));
        }
    }

    /**
     * Notify letter creator (Auditor) about manager's approval or rejection decision.
     */
    public static function notifyApprovalDecision(Letter $letter): void
    {
        $creator = $letter->creator;
        if (! $creator) {
            return;
        }

        $url = $letter->scope === 'external' ? route('letters.external') : route('letters.internal');

        if ($letter->approval_status === 'rejected') {
            // Hapus notifikasi revisi sebelumnya untuk surat ini jika ada
            $creator->notifications()
                ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
                ->where('data', 'like', '%"reference_type":"letter_revision"%')
                ->delete();

            $creator->notify(new GeneralSystemNotification([
                'title' => 'Surat Keluar Perlu Revisi',
                'message' => "Surat {$letter->letter_number} ditolak oleh Manager SPI" . ($letter->approval_notes ? ": \"{$letter->approval_notes}\"" : " dan memerlukan revisi."),
                'url' => $url,
                'type' => 'approval',
                'reference_type' => 'letter_revision',
                'reference_id' => (string) $letter->id,
            ]));
        } elseif ($letter->approval_status === 'approved') {
            $creator->notify(new GeneralSystemNotification([
                'title' => 'Surat Keluar Disetujui',
                'message' => "Surat {$letter->letter_number} telah disetujui resmi oleh Manager SPI.",
                'url' => $url,
                'type' => 'approval',
                'reference_type' => 'letter_approved',
                'reference_id' => (string) $letter->id,
            ]));

            // Jika surat keluar ditujukan ke unit kerja/departemen Auditee, kirimkan pemberitahuan resmi
            if ($letter->recipient_department_id) {
                $auditees = User::where('role', 'auditee')
                    ->where('department_id', $letter->recipient_department_id)
                    ->get();

                foreach ($auditees as $auditee) {
                    if (! self::hasNotification($auditee, 'letter_received', (string) $letter->id)) {
                        $isFollowup = in_array($letter->followup_status, ['pending', 'in_progress']);
                        $auditee->notify(new GeneralSystemNotification([
                            'title' => $isFollowup ? 'Tindak Lanjut Audit Eksternal' : 'Surat Keluar SPI Diterima',
                            'message' => $isFollowup
                                ? "Surat resmi {$letter->letter_number} telah disahkan Manager SPI. Mohon tindak lanjuti rekomendasi audit."
                                : "Surat resmi {$letter->letter_number} ({$letter->subject}) telah diterbitkan untuk unit kerja Anda.",
                            'url' => $url,
                            'type' => $isFollowup ? 'followup' : 'approval',
                            'reference_type' => 'letter_received',
                            'reference_id' => (string) $letter->id,
                        ]));
                    }
                }
            }
        }
    }

    /**
     * Check if a notification with specific reference already exists for the user.
     */
    private static function hasNotification(User $user, string $referenceType, string $referenceId): bool
    {
        return $user->notifications()
            ->where('data', 'like', '%"reference_type":"' . $referenceType . '"%')
            ->where('data', 'like', '%"reference_id":"' . $referenceId . '"%')
            ->exists();
    }
}

