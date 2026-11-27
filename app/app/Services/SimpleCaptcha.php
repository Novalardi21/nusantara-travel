<?php

namespace App\Services;

use Illuminate\Http\Request;

class SimpleCaptcha
{
    private const SESSION_TARGET = 'captcha_target';

    private const SESSION_TOKEN = 'captcha_token';

    public function generate(Request $request): array
    {
        $target = random_int(55, 85);
        $token = bin2hex(random_bytes(16));

        $request->session()->put(self::SESSION_TARGET, $target);
        $request->session()->put(self::SESSION_TOKEN, $token);

        return [
            'target' => $target,
            'token' => $token,
        ];
    }

    public function validate(Request $request): bool
    {
        $target = $request->session()->pull(self::SESSION_TARGET);
        $token = $request->session()->pull(self::SESSION_TOKEN);
        $submittedPosition = $request->input('captcha_position');
        $submittedToken = $request->input('captcha_token');

        if (! is_int($target) || ! is_string($token) || ! is_string($submittedToken)) {
            return false;
        }

        if (! hash_equals($token, $submittedToken) || ! is_numeric($submittedPosition)) {
            return false;
        }

        $position = (int) $submittedPosition;

        return $position >= 0
            && $position <= 100
            && abs($position - $target) <= 3;
    }
}
