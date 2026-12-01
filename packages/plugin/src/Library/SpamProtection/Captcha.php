<?php

namespace Solspace\Calendar\Library\SpamProtection;

use GuzzleHttp\ClientInterface;
use Solspace\Calendar\Models\SettingsModel;

class Captcha
{
    private const PROVIDERS = [
        'turnstile' => ['url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify', 'field' => 'cf-turnstile-response'],
        'hcaptcha' => ['url' => 'https://api.hcaptcha.com/siteverify', 'field' => 'h-captcha-response'],
        'recaptcha-v3' => ['url' => 'https://www.google.com/recaptcha/api/siteverify', 'field' => 'g-recaptcha-response'],
        'recaptcha' => ['url' => 'https://www.google.com/recaptcha/api/siteverify', 'field' => 'g-recaptcha-response'],
    ];

    public function __construct(private ?ClientInterface $client = null) {}

    /** Only public configuration is exposed to templates. */
    public function getClientConfig(SettingsModel $settings, string $purpose = 'booking'): ?array
    {
        if (!$this->enabled($settings, $purpose)) {
            return null;
        }

        $config = [
            'provider' => $settings->getCaptchaProvider(),
            'siteKey' => $settings->getCaptchaSiteKey(),
            'responseField' => self::PROVIDERS[$settings->getCaptchaProvider()]['field'] ?? 'captchaToken',
            'action' => $this->action($settings->getCaptchaProvider(), $purpose),
        ];

        if ($settings->getUsesEnterpriseRecaptcha()) {
            $config['verificationMode'] = 'enterprise';
        }

        return $config;
    }

    public function verify(SettingsModel $settings, mixed $token, ?string $ip = null, string $purpose = 'booking', ?string $userAgent = null): bool
    {
        return CaptchaResult::Passed === $this->assess($settings, $token, $ip, $purpose, $userAgent);
    }

    public function assess(SettingsModel $settings, mixed $token, ?string $ip = null, string $purpose = 'booking', ?string $userAgent = null): CaptchaResult
    {
        $provider = $settings->getCaptchaProvider();
        if (!$this->enabled($settings, $purpose)) {
            return CaptchaResult::Passed;
        }
        $enterprise = $settings->getUsesEnterpriseRecaptcha();
        $siteKey = $settings->getCaptchaSiteKey();
        $secret = $enterprise ? $settings->getRecaptchaApiKey() : $settings->getCaptchaSecretKey();
        $project = $enterprise ? $settings->getRecaptchaProjectId() : '';
        if (!isset(self::PROVIDERS[$provider]) || !$siteKey || !$secret
            || ($enterprise && !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.:-]*$/D', $project))) {
            \Craft::warning('Calendar CAPTCHA is enabled but its provider or keys are not configured.', __METHOD__);

            return CaptchaResult::Rejected;
        }

        $scoreBased = 'recaptcha-v3' === $provider;
        $minimumScore = $settings->recaptchaMinimumScore;
        if ($scoreBased && (!is_numeric($minimumScore) || !is_finite((float) $minimumScore) || (float) $minimumScore < 0 || (float) $minimumScore > 1)) {
            return CaptchaResult::Rejected;
        }
        if (!\is_string($token) || '' === trim($token) || \strlen($token) > ('turnstile' === $provider ? 2048 : 8192)) {
            return CaptchaResult::Rejected;
        }

        $expectedAction = $this->action($provider, $purpose);
        $options = ['connect_timeout' => 3, 'timeout' => 10, 'allow_redirects' => false, 'http_errors' => false];
        if ($enterprise) {
            $url = 'https://recaptchaenterprise.googleapis.com/v1/projects/'.rawurlencode($project).'/assessments';
            $event = ['token' => $token, 'siteKey' => $siteKey];
            if ($ip) {
                $event['userIpAddress'] = $ip;
            }
            if ($userAgent) {
                $event['userAgent'] = $userAgent;
            }
            if ($scoreBased) {
                $event['expectedAction'] = $expectedAction;
            }
            $options['headers'] = ['X-Goog-Api-Key' => $secret];
            $options['json'] = ['event' => $event];
        } else {
            $url = self::PROVIDERS[$provider]['url'];
            $params = ['secret' => $secret, 'response' => $token];
            if ($ip) {
                $params['remoteip'] = $ip;
            }
            if ('hcaptcha' === $provider) {
                $params['sitekey'] = $siteKey;
            }
            $options['form_params'] = $params;
        }

        try {
            $response = ($this->client ?? \Craft::createGuzzleClient())->request('POST', $url, $options);
            if (200 !== $response->getStatusCode()) {
                return CaptchaResult::Rejected;
            }
            $result = json_decode((string) $response->getBody(), true, 512, \JSON_THROW_ON_ERROR);
            if (!\is_array($result)) {
                return CaptchaResult::Rejected;
            }

            // Only explicit provider rejections qualify for review.
            // Retryable challenges, ambiguous errors and misconfiguration still return an error.
            if (!$enterprise && false === ($result['success'] ?? null) && ['invalid-input-response'] === ($result['error-codes'] ?? null)) {
                return match ($provider) {
                    'turnstile' => CaptchaResult::TurnstileRejected,
                    'hcaptcha' => CaptchaResult::HcaptchaRejected,
                    default => CaptchaResult::RecaptchaRejected,
                };
            }

            if (!$settings->getUsesRecaptcha()) {
                return true === ($result['success'] ?? false)
                    && ('turnstile' !== $provider || $expectedAction === ($result['action'] ?? null))
                    ? CaptchaResult::Passed : CaptchaResult::Rejected;
            }

            if ($enterprise) {
                $properties = $result['tokenProperties'] ?? null;
                if (!\is_array($properties) || isset($result['error'])) {
                    return CaptchaResult::Rejected;
                }
                if (true !== ($properties['valid'] ?? null)) {
                    return false === ($properties['valid'] ?? null) && 'MALFORMED' === ($properties['invalidReason'] ?? null)
                        ? CaptchaResult::RecaptchaRejected : CaptchaResult::Rejected;
                }
                $score = $result['riskAnalysis']['score'] ?? null;
            } else {
                if (!$this->isValidLegacyRecaptcha($result, $scoreBased)) {
                    return CaptchaResult::Rejected;
                }
                $properties = $result;
                $score = $result['score'] ?? null;
            }

            $allowedHostnames = $settings->getRecaptchaAllowedHostnames();
            $hostname = $properties['hostname'] ?? null;
            if ($allowedHostnames && (!\is_string($hostname) || !\in_array(strtolower(rtrim($hostname, '.')), $allowedHostnames, true))) {
                return CaptchaResult::Rejected;
            }

            if (!$scoreBased) {
                return CaptchaResult::Passed;
            }
            if ($expectedAction !== ($properties['action'] ?? null)
                || (!\is_int($score) && !\is_float($score)) || !is_finite((float) $score) || $score < 0 || $score > 1) {
                return CaptchaResult::Rejected;
            }

            return $score < (float) $minimumScore ? CaptchaResult::LowScore : CaptchaResult::Passed;
        } catch (\Throwable) {
            // HTTP exceptions may contain the secret/token. Never log their messages or request bodies.
            \Craft::warning('Calendar CAPTCHA verification could not be completed ('.$provider.').', __METHOD__);

            return CaptchaResult::Rejected;
        }
    }

    private function isValidLegacyRecaptcha(array $result, bool $scoreBased): bool
    {
        if (true !== ($result['success'] ?? false) || (!$scoreBased && \array_key_exists('score', $result))) {
            return false;
        }

        // Migrated keys can return a fixed score and success=true when quota runs out.
        $codes = $result['error-codes'] ?? [];
        if (!\is_array($codes) || $codes) {
            return false;
        }
        foreach ([$result['error'] ?? '', $result['error-message'] ?? ''] as $message) {
            if (\is_string($message) && str_contains(strtolower($message), 'quota')) {
                return false;
            }
        }

        return true;
    }

    private function enabled(SettingsModel $settings, string $purpose): bool
    {
        if (!\in_array($purpose, ['booking', 'event'], true)) {
            throw new \InvalidArgumentException('Choose booking or event spam protection.');
        }

        return 'none' !== $settings->getCaptchaProvider() && ('booking' === $purpose ? $settings->captchaProtectBookings : $settings->captchaProtectEvents);
    }

    private function action(string $provider, string $purpose): string
    {
        return 'calendar'.('recaptcha-v3' === $provider ? '_' : '-').$purpose;
    }
}
