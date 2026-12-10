<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Roster;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    /** New temporary password, emailed to the student / faculty member. */
    public function resetPassword(User $user)
    {
        abort_unless(in_array($user->role, ['student', 'faculty'], true), 404);
        $password = Str::password(10, symbols: false);
        $user->password = $password;
        $user->save();

        return Roster::mailPassword($user, $password)
            ? back()->with('success', "A new temporary password was emailed to {$user->email}.")
            : back()->with('error', "The password was reset, but the email to {$user->email} could not be sent.");
    }
}
