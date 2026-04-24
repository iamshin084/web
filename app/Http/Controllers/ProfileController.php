<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Illuminate\Support\Facades\Schema;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        $userId = (int) ($user->user_id ?? $user->id);
        $accountType = (int) ($user->account_type ?? 0);
        $currentIsAdmin = in_array($accountType, [1, 3], true);
        $roleLabel = match ($accountType) {
            1 => 'Administrator',
            3 => 'Principal',
            default => 'Faculty',
        };

        $isEditMode = (bool) $request->query('edit');

        $schoolName = '';
        if ((int) ($user->school_id ?? 0) > 0) {
            $schoolName = (string) DB::table('schools')->where('id', (int) ($user->school_id ?? 0))->value('name');
        }
        $schoolName = $schoolName !== '' ? $schoolName : 'Not assigned';

        $currentProgramName = 'Not specified';
        if ((int) ($user->program_id ?? 0) > 0) {
            $currentProgramName = (string) DB::table('programs')->where('id', (int) ($user->program_id ?? 0))->value('program_name');
            if ($currentProgramName === '') {
                $currentProgramName = 'Not specified';
            }
        }

        $hasStatus = Schema::hasColumn('users', 'status');
        $userStatus = $hasStatus ? (string) ($user->status ?? '') : '';

        $nameParts = preg_split('/\s+/', trim((string) ($user->name ?? '')));
        $initials = '';
        if ($currentIsAdmin) {
            $initials = strtoupper(substr(trim((string) ($user->name ?? '')), 0, 1));
        } elseif (is_array($nameParts) && count($nameParts) >= 2) {
            $initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[count($nameParts) - 1] ?? '', 0, 1));
        } else {
            $initials = strtoupper(substr((string) ($user->name ?? ''), 0, 2));
        }

        $viewData = [
            'user' => $user,
            'user_id' => $userId,
            'current_is_admin' => $currentIsAdmin,
            'role_label' => $roleLabel,
            'is_edit_mode' => $isEditMode,
            'can_edit_picture' => true,
            'initials' => $initials,
            'current_program_name' => $currentProgramName,
            'school_name' => $schoolName,
            'has_status' => $hasStatus,
            'user_status' => $userStatus,
            'mobile_phone' => (string) ($user->mobile_phone ?? ''),
        ];

        // Dedicated UI for faculty (account_type = 2); admins/principals keep the shared profile view.
        if ($accountType === 2) {
            return view('profile.edit-faculty', $viewData);
        }

        return view('profile.edit', $viewData);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $accountType = (int) ($user->account_type ?? 0);
        $currentIsAdmin = in_array($accountType, [1, 3], true);
        $userId = (int) ($user->user_id ?? $user->id);

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (! in_array($ext, $allowed, true)) {
                return redirect()->route('profile.edit')->with('error_message', 'Invalid file type.');
            }
            if ($file->getSize() > 2 * 1024 * 1024) {
                return redirect()->route('profile.edit')->with('error_message', 'File too large. Max 2MB.');
            }

            $uploadDir = public_path('uploads/profile_pictures/');
            if (! is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $newFilename = 'profile_' . $userId . '_' . time() . '.' . $ext;
            $file->move($uploadDir, $newFilename);

            DB::table('users')->where('id', $user->id)->update(['profile_picture' => $newFilename]);
            session()->flash('success_message', 'Profile picture updated successfully.');
            return redirect()->route('profile.edit');
        }

        if ($currentIsAdmin) {
            $validated = $request->validate([
                'name'             => ['required', 'string', 'max:255'],
                'email'            => ['required', 'email', 'max:255'],
                'mobile_phone'     => ['nullable', 'string', 'max:20'],
                'password'         => ['nullable', 'string', 'min:8'],
                'confirm_password' => ['nullable', 'string'],
            ]);

            $password = $request->input('password');
            $confirm  = (string) $request->input('confirm_password', '');
            if (! empty($password)) {
                if ((string) $password !== $confirm) {
                    session()->flash('error_message', 'Passwords do not match.');
                    return redirect()->route('profile.edit', ['edit' => 1])->withInput();
                }
                $user->password = Hash::make((string) $password);
            }

            $email = (string) $validated['email'];
            if ($user->email !== $email) {
                $user->email_verified_at = null;
            }

            $user->name         = (string) $validated['name'];
            $user->email        = $email;
            $user->mobile_phone = trim((string) ($validated['mobile_phone'] ?? '')) !== ''
                ? trim((string) $validated['mobile_phone'])
                : null;
            $user->save();

            session()->flash(
                'success_message',
                'Profile updated successfully.' . (! empty($password) ? ' Password updated.' : '')
            );

            return redirect()->route('profile.edit');
        }

        // Faculty may only update email and phone number.
        $validated = $request->validate([
            'email'        => ['required', 'email', 'max:255'],
            'mobile_phone' => ['nullable', 'string', 'max:20'],
        ]);

        $email       = (string) $validated['email'];
        $mobilePhone = trim((string) ($validated['mobile_phone'] ?? ''));

        if ($user->email !== $email) {
            $user->email_verified_at = null;
        }

        $user->email        = $email;
        $user->mobile_phone = $mobilePhone !== '' ? $mobilePhone : null;
        $user->save();

        session()->flash('success_message', 'Profile updated successfully.');
        return redirect()->route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
