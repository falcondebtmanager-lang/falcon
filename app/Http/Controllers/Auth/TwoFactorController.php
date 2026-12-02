<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TwoFactorController extends Controller
{
    public function setup(Request $request, TotpService $totp)
    {
        $user = $request->user();

        if ($user->hasTwoFactor()) {
            return redirect()->route('dashboard');
        }

        $secret = $request->session()->get('2fa_pending_secret');

        if (! $secret) {
            $secret = $totp->generateSecret();
            $request->session()->put('2fa_pending_secret', $secret);
        }

        return view('auth.two-factor.setup', [
            'secret' => $secret,
            'uri' => $totp->uri($secret, $user->email),
        ]);
    }

    public function enable(Request $request, TotpService $totp, AuditLogger $audit)
    {
        $user = $request->user();

        if ($user->hasTwoFactor()) {
            return redirect()->route('dashboard');
        }

        $request->validate(['code' => ['required', 'string']]);

        $secret = $request->session()->get('2fa_pending_secret');

        if (! $secret || ! $totp->verify($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is not valid. Please try again.']);
        }

        $recoveryCodes = $totp->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => collect($recoveryCodes)->map(fn (string $code) => Hash::make($code))->all(),
        ])->save();

        $request->session()->forget('2fa_pending_secret');
        $request->session()->put('2fa_verified', true);
        $request->session()->flash('recovery_codes_once', $recoveryCodes);

        $audit->log('auth.two_factor_enabled', $user, [], $user);

        return redirect()->route('two-factor.recovery-codes');
    }

    public function recoveryCodes(Request $request)
    {
        $codes = $request->session()->get('recovery_codes_once');

        if (! $codes) {
            return redirect()->route('dashboard');
        }

        return view('auth.two-factor.recovery-codes', ['codes' => $codes]);
    }

    public function challenge(Request $request)
    {
        $user = $request->user();

        if (! $user->hasTwoFactor()) {
            return redirect()->route('two-factor.setup');
        }

        if ($request->session()->get('2fa_verified')) {
            return redirect()->route('dashboard');
        }

        return view('auth.two-factor.challenge');
    }

    public function verify(Request $request, TotpService $totp, AuditLogger $audit)
    {
        $user = $request->user();

        if (! $user->hasTwoFactor()) {
            return redirect()->route('two-factor.setup');
        }

        $request->validate(['code' => ['required', 'string']]);
        $code = (string) $request->input('code');

        $valid = $totp->verify($user->two_factor_secret, $code);

        if (! $valid) {
            $valid = $this->consumeRecoveryCode($user, $code);
        }

        if (! $valid) {
            return back()->withErrors(['code' => 'That code is not valid.']);
        }

        $request->session()->regenerate();
        $request->session()->put('2fa_verified', true);
        $audit->log('auth.two_factor_verified', $user, [], $user);

        return redirect()->intended(route('dashboard'));
    }

    private function consumeRecoveryCode($user, string $code): bool
    {
        $plain = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code));

        if (strlen($plain) === 10) {
            $code = substr($plain, 0, 5).'-'.substr($plain, 5, 5);
        } else {
            $code = strtoupper(str_replace(' ', '', $code));
        }

        $codes = $user->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $hashed) {
            if (Hash::check($code, $hashed)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
