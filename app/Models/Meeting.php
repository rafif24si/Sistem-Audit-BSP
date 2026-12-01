<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Meeting extends Model
{
    use HasFactory, SoftDeletes;

    public const DEFAULT_MINUTES_POINT_TITLES = [
        'attendees' => 'Peserta Rapat',
        'basis' => 'Dasar Pelaksanaan Rapat',
        'opening' => 'Pembukaan',
        'directions' => 'Arahan Direktur, General Manager dan Paparan Manajer Finance & ICT serta Manajer SPRM',
        'responses' => 'Tanggapan dan Arahan Dewan Komisaris',
        'decisions' => 'Keputusan Rapat',
    ];

    protected $fillable = [
        'title',
        'letter_number',
        'sub_agenda',
        'meeting_type',
        'meeting_mode',
        'platform',
        'meeting_date_start',
        'meeting_date_end',
        'start_time',
        'end_time',
        'location',
        'invitees',
        'discussion_points',
        'decisions',
        'minutes_attendees',
        'minutes_basis',
        'minutes_opening',
        'minutes_directions',
        'minutes_responses',
        'minutes_decisions',
        'minutes_point_titles',
        'additional_minutes_points',
        'confidentiality',
        'status',
        'attachment_path',
        'is_past_archive',
        'minutes_attachment_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date_start' => 'date',
            'meeting_date_end' => 'date',
            'invitees' => 'array',
            'minutes_point_titles' => 'array',
            'additional_minutes_points' => 'array',
            'is_past_archive' => 'boolean',
        ];
    }

    /**
     * Resolve custom or default title for Executive E-Notulen points I-VI.
     */
    public function getResolvedPointTitle(string $key): string
    {
        $customTitles = is_array($this->minutes_point_titles) ? $this->minutes_point_titles : [];
        $custom = isset($customTitles[$key]) ? trim((string) $customTitles[$key]) : '';

        return $custom !== ''
            ? $custom
            : (self::DEFAULT_MINUTES_POINT_TITLES[$key] ?? '');
    }

    /**
     * Convert positive integer to uppercase Roman numeral for PDF minutes numbering.
     */
    public static function toRoman(int $number): string
    {
        if ($number <= 0) {
            return (string) $number;
        }

        $map = [
            'M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400,
            'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40,
            'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1,
        ];

        $result = '';
        foreach ($map as $roman => $value) {
            while ($number >= $value) {
                $result .= $roman;
                $number -= $value;
            }
        }

        return $result;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class);
    }

    /**
     * Check whether the user holds internal Dewan Komisaris / Sekretariat access
     * (Super Admin, Komisaris/Komite Audit, Auditor/Staf Sekretariat, or active PJS).
     */
    public static function userHasInternalMinutesAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return in_array($user->role, ['super_admin', 'manager_spi', 'auditor'], true)
            || (bool) $user->is_pjs_active;
    }

    /**
     * Collect normalized emails linked to a user (account email & employee master email).
     *
     * @return array<int, string>
     */
    public static function collectUserEmails(User $user): array
    {
        $user->loadMissing('employee');
        $emails = array_filter([
            strtolower(trim((string) $user->email)),
            strtolower(trim((string) ($user->employee?->email ?? ''))),
        ]);

        return array_values(array_unique($emails));
    }

    /**
     * Check whether a user is invited to this meeting by name, account email, or employee email.
     */
    public function isUserInvited(User $user): bool
    {
        $userEmails = self::collectUserEmails($user);
        $invitees = is_array($this->invitees) ? $this->invitees : [];
        $normalizedInvitees = array_map(fn ($v) => strtolower(trim((string) $v)), $invitees);

        if (in_array(strtolower(trim((string) $user->name)), $normalizedInvitees, true)) {
            return true;
        }

        foreach ($userEmails as $email) {
            if (in_array($email, $normalizedInvitees, true)) {
                return true;
            }
        }

        if (! empty($userEmails) && $this->attendances()->whereIn('email', $userEmails)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the given user may access this meeting & its minutes
     * according to its confidentiality classification (Biasa, Terbatas, Rahasia).
     */
    public function canBeAccessedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (self::userHasInternalMinutesAccess($user)) {
            return true;
        }

        if ($this->confidentiality === 'Rahasia') {
            return false;
        }

        if ($this->confidentiality === 'Biasa') {
            return true;
        }

        return $this->created_by === $user->id || $this->isUserInvited($user);
    }

    /**
     * Scope query to only meetings accessible by the given user based on confidentiality.
     */
    public function scopeAccessibleBy(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if (self::userHasInternalMinutesAccess($user)) {
            return $query;
        }

        $userEmails = self::collectUserEmails($user);

        return $query->where(function (Builder $outer) use ($user, $userEmails) {
            // 1. Biasa: terbuka untuk seluruh departemen / PIC
            $outer->where('confidentiality', 'Biasa')
                // 2. Terbatas: hanya dapat diakses jika pembuat atau terdaftar di undangan / RSVP
                ->orWhere(function (Builder $limited) use ($user, $userEmails) {
                    $limited->where('confidentiality', 'Terbatas')
                        ->where(function (Builder $invited) use ($user, $userEmails) {
                            $invited->where('created_by', $user->id)
                                ->orWhereJsonContains('invitees', $user->name);

                            foreach ($userEmails as $email) {
                                $invited->orWhereJsonContains('invitees', $email);
                            }

                            if (! empty($userEmails)) {
                                $invited->orWhereHas('attendances', function (Builder $aq) use ($userEmails) {
                                    $aq->whereIn('email', $userEmails);
                                });
                            }
                        });
                });
            // 3. Rahasia: tidak ditampilkan bagi non-internal (auditee)
        });
    }
}
