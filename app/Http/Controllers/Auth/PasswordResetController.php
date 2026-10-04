<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    private const TABLE = 'password_reset_tokens_custom';
    private const EXPIRY_MINUTES = 30;

    /**
     * Show forgot password form.
     * Accepts phone OR email.
     */
    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send reset token to user.
     * Strategy:
     *   email provided → send email
     *   phone provided → SMS/WhatsApp not configured yet; in local dev
     *     the reset link is shown on screen instead.
     *
     * The on-screen link is ONLY shown when APP_ENV=local. Showing it in
     * production would let anyone who knows a phone number take over
     * that account.
     */
    public function sendResetToken(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string|max:255',
        ]);

        $identifier = trim($request->identifier);
        $isEmail    = (bool) filter_var($identifier, FILTER_VALIDATE_EMAIL);

        // Same generic message whether or not the account exists, to
        // prevent user enumeration.
        $generic = 'If an account exists with this email or phone, '
            . 'you will receive reset instructions.';

        // Same field detection as AuthController::login
        $user = User::where($isEmail ? 'email' : 'phone', $identifier)->first();

        if (! $user) {
            return back()->with('success', $generic);
        }

        $token   = Str::random(64);
        $expires = Carbon::now()->addMinutes(self::EXPIRY_MINUTES);

        DB::table(self::TABLE)->updateOrInsert(
            ['identifier' => $identifier],
            [
                'token'      => Hash::make($token),
                'type'       => $isEmail ? 'email' : 'phone',
                'expires_at' => $expires,
                'created_at' => Carbon::now(),
            ]
        );

        $url = route('password.reset.form', [
            'token'      => $token,
            'identifier' => $identifier,
        ]);

        if ($isEmail) {
            try {
                Mail::send(
                    'emails.password-reset',
                    [
                        'user'    => $user,
                        'expires' => $expires,
                        'url'     => $url,
                    ],
                    function ($mail) use ($user) {
                        $mail->to($user->email)
                             ->subject('Reset Password — Desa Punggul Helpdesk');
                    }
                );

                return back()->with('success', $generic);
            } catch (\Exception $e) {
                Log::error('Password reset email failed: ' . $e->getMessage());
                // Falls through: on local the link is shown below,
                // elsewhere the user just sees the generic message.
            }
        }

        // Phone users OR email send failed.
        // In production: send $url via SMS/WhatsApp here.
        if (app()->environment('local')) {
            return back()->with([
                'success'   => 'Password reset code generated. '
                    . 'Use the link below to reset your password.',
                'reset_url' => $url,
            ]);
        }

        return back()->with('success', $generic);
    }

    /**
     * Show reset password form.
     */
    public function showResetForm(Request $request)
    {
        $token      = $request->query('token');
        $identifier = $request->query('identifier');

        if (! $token || ! $identifier) {
            return redirect()
                ->route('password.forgot')
                ->withErrors(['token' => 'Invalid reset link.']);
        }

        return view('auth.reset-password', [
            'token'      => $token,
            'identifier' => $identifier,
        ]);
    }

    /**
     * Reset the password.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
            'token'      => 'required|string',
            'password'   => 'required|string|min:8|confirmed',
        ]);

        $identifier = $request->identifier;

        $record = DB::table(self::TABLE)
            ->where('identifier', $identifier)
            ->first();

        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->withErrors([
                'token' => 'Invalid or expired reset link.',
            ]);
        }

        if (Carbon::now()->gt(Carbon::parse($record->expires_at))) {
            DB::table(self::TABLE)->where('identifier', $identifier)->delete();

            return back()->withErrors([
                'token' => 'Reset link has expired. Please request a new one.',
            ]);
        }

        $user = User::where($record->type === 'email' ? 'email' : 'phone', $identifier)
            ->first();

        if (! $user) {
            return back()->withErrors([
                'token' => 'Invalid or expired reset link.',
            ]);
        }

        $user->password = Hash::make($request->password);
        // Rotating the remember token kills "remember me" cookies too
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Sign the user out everywhere (SESSION_DRIVER=database)
        DB::table('sessions')->where('user_id', $user->id)->delete();

        // Token is single-use
        DB::table(self::TABLE)->where('identifier', $identifier)->delete();

        // Guest request, so set user_id explicitly (AuditLog::log uses auth()->id())
        AuditLog::create([
            'user_id'     => $user->id,
            'action'      => 'password.reset',
            'target_type' => 'User',
            'target_id'   => $user->id,
            'new_values'  => ['via' => $record->type],
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Password reset successfully. '
                . 'Please log in with your new password.');
    }
}
