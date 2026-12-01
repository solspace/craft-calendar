<?php

namespace Solspace\Calendar\Library\SpamProtection;

enum CaptchaResult: string
{
    case Passed = 'passed';
    case Rejected = 'rejected';
    case LowScore = 'recaptcha-low-score';
    case TurnstileRejected = 'turnstile-invalid-token';
    case HcaptchaRejected = 'hcaptcha-invalid-token';
    case RecaptchaRejected = 'recaptcha-invalid-token';

    public function canQuarantine(): bool
    {
        return match ($this) {
            self::LowScore, self::TurnstileRejected, self::HcaptchaRejected, self::RecaptchaRejected => true,
            self::Passed, self::Rejected => false,
        };
    }
}
