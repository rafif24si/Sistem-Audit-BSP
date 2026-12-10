<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Employee;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        DB::transaction(function () use ($user, $request) {
            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            // Sinkronkan perubahan nama & email ke Master Pegawai tertaut (Single Source of Truth 2 arah)
            if ($user->employee_id) {
                Employee::withTrashed()
                    ->where('id', $user->employee_id)
                    ->update([
                        'name' => $user->name,
                        'email' => $user->email,
                    ]);
            }
        });

        ActivityLogger::log(
            'UPDATE_PROFILE',
            "Memperbarui informasi profil akun ({$user->name} / {$user->email}).",
            $user->id,
            $oldValues,
            [
                'name' => $user->name,
                'email' => $user->email,
            ]
        );

        return Redirect::route('profile.edit');
    }
}
