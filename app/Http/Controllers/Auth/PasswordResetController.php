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
     * Send reset token to user. Reset links are ONLY ever delivered by
     * email — never shown on screen — so knowing someone's phone number
     * is not enough to take over their account.
     *   email entered → send to that email
     *   phone entered → send to the email registered with that phone;
     *     phone-only accounts must reset in person at the village office
     */
    public function sendResetToken(Request $request)
    {
        $t = $this->translator();

        $request->validate([
            'identifier' => 'required|string|max:255',
        ] + \App\Rules\Turnstile::rules($t(
            'Please complete the security check (are you human?) and try again.',
            'Selesaikan dulu pemeriksaan keamanan (bukan robot), lalu coba lagi.'
        )), [
            'identifier.*' => $t('Enter your email or phone number.', 'Masukkan email atau nomor HP Anda.'),
        ]);

        $identifier = trim($request->identifier);
        $isEmail    = (bool) filter_var($identifier, FILTER_VALIDATE_EMAIL);

        // Same generic message whether or not the account exists, to
        // prevent user enumeration. Flashes are bilingual (partials/flash-text).
        $generic = [
            'en' => 'If an account exists with this email or phone, you will receive reset instructions.',
            'id' => 'Jika ada akun dengan email atau nomor HP ini, petunjuk atur ulang kata sandi akan dikirim.',
        ];

        // Same field detection as AuthController::login
        // Deactivated accounts get the same generic answer as unknown ones
        $user = User::active()->where($isEmail ? 'email' : 'phone', $identifier)->first();

        if (! $user) {
            return back()->with('success', $generic);
        }

        if (! $isEmail && ! $user->email) {
            return back()->with('success', [
                'en' => 'This account was registered with a phone number only. Please visit the village office in person '
                    . 'to reset your password, or contact admin at admin@desapunggul.id',
                'id' => 'Akun ini hanya terdaftar dengan nomor HP. Silakan datang ke kantor desa untuk mengatur ulang '
                    . 'kata sandi, atau hubungi admin di admin@desapunggul.id',
            ]);
        }

        // Token is always keyed by the email it is delivered to
        // (resetPassword() looks the user up by identifier + type).
        $email   = $user->email;
        $token   = Str::random(64);
        $expires = Carbon::now()->addMinutes(self::EXPIRY_MINUTES);

        DB::table(self::TABLE)->updateOrInsert(
            ['identifier' => $email],
            [
                'token'      => Hash::make($token),
                'type'       => 'email',
                'expires_at' => $expires,
                'created_at' => Carbon::now(),
            ]
        );

        $url = route('password.reset.form', [
            'token'      => $token,
            'identifier' => $email,
        ]);

        try {
            Mail::send(
                'emails.password-reset',
                [
                    'user'    => $user,
                    'expires' => $expires,
                    'url'     => $url,
                ],
                function ($mail) use ($email) {
                    $mail->to($email)
                         ->subject('Reset Password — Desa Punggul Helpdesk');
                }
            );
        } catch (\Exception $e) {
            Log::error('Password reset email failed: ' . $e->getMessage());

            return back()->withErrors([
                'identifier' => $t(
                    'We could not send the reset email right now. Please try again later or contact admin at admin@desapunggul.id',
                    'Email atur ulang kata sandi belum bisa dikirim. Coba lagi nanti atau hubungi admin di admin@desapunggul.id'
                ),
            ]);
        }

        return back()->with('success', $isEmail ? $generic : [
            'en' => 'Reset instructions were sent to the email address registered with this phone number.',
            'id' => 'Petunjuk atur ulang kata sandi sudah dikirim ke email yang terdaftar dengan nomor HP ini.',
        ]);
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
                ->withErrors(['token' => $this->translator()('Invalid reset link.', 'Tautan atur ulang tidak valid.')]);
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
        $t       = $this->translator();
        $invalid = $t('Invalid or expired reset link.', 'Tautan atur ulang tidak valid atau sudah kedaluwarsa.');

        $request->validate([
            'identifier' => 'required|string',
            'token'      => 'required|string',
            'password'   => 'required|string|min:8|confirmed',
        ], [
            'identifier.*'       => $invalid,
            'token.*'            => $invalid,
            'password.required'  => $t('Enter a new password.', 'Masukkan kata sandi baru.'),
            'password.min'       => $t('Password must be at least 8 characters.', 'Kata sandi minimal 8 karakter.'),
            'password.confirmed' => $t('Passwords do not match.', 'Konfirmasi kata sandi tidak cocok.'),
        ]);

        $identifier = $request->identifier;

        $record = DB::table(self::TABLE)
            ->where('identifier', $identifier)
            ->first();

        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->withErrors([
                'token' => $invalid,
            ]);
        }

        if (Carbon::now()->gt(Carbon::parse($record->expires_at))) {
            DB::table(self::TABLE)->where('identifier', $identifier)->delete();

            return back()->withErrors([
                'token' => $t('Reset link has expired. Please request a new one.', 'Tautan atur ulang sudah kedaluwarsa. Silakan minta tautan baru.'),
            ]);
        }

        $user = User::active()
            ->where($record->type === 'email' ? 'email' : 'phone', $identifier)
            ->first();

        if (! $user) {
            return back()->withErrors([
                'token' => $invalid,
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
            ->with('success', [
                'en' => 'Password reset successfully. Please log in with your new password.',
                'id' => 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.',
            ]);
    }

    /** Picks the message for the UI language (SetLocale), like ProfileController. */
    private function translator(): \Closure
    {
        return fn (string $en, string $id) => app()->getLocale() === 'en' ? $en : $id;
    }
}
