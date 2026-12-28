<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Menentukan email mana yang boleh menjadi Admin (BR-01).
 */
class HealthcareEmailPolicy
{
    private const PUBLIC_DOMAINS = [
        'gmail.com', 'googlemail.com', 'icloud.com', 'me.com', 'mac.com', 'msn.com',
        'aol.com', 'mail.com', 'gmx.com', 'gmx.net', 'zoho.com', 'yandex.com',
        'proton.me', 'protonmail.com', 'pm.me', 'ymail.com', 'rocketmail.com',
    ];

    /** Penyedia email umum yang punya banyak domain negara, mis. yahoo.co.id. */
    private const PUBLIC_DOMAIN_PATTERN = '/^(yahoo|hotmail|outlook|live)\.(com|fr|de|co|co\.[a-z]{2}|com\.[a-z]{2})$/';

    public function allows(?string $email): bool
    {
        $email = strtolower(trim((string) $email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        // Pengecualian yang disengaja untuk satu alamat tertentu (ADMIN_ALLOWED_EMAILS).
        if (in_array($email, $this->allowedEmails(), true)) {
            return true;
        }

        $domain = substr($email, strrpos($email, '@') + 1);

        // Email umum ditolak walaupun domainnya tidak sengaja dimasukkan ke .env.
        return ! $this->isPublicDomain($domain)
            && in_array($domain, $this->allowedDomains(), true);
    }

    /** @return list<string> */
    public function allowedEmails(): array
    {
        return array_values(array_filter(array_map(
            fn (string $email) => strtolower(trim($email)),
            config('pulih.admin_allowed_emails', []),
        )));
    }

    /** @return list<string> */
    public function allowedDomains(): array
    {
        $domains = array_map(
            fn (string $domain) => ltrim(strtolower(trim($domain)), '@'),
            config('pulih.admin_allowed_email_domains', []),
        );

        return array_values(array_filter(
            $domains,
            fn (string $domain) => $domain !== '' && ! $this->isPublicDomain($domain),
        ));
    }

    private function isPublicDomain(string $domain): bool
    {
        return in_array($domain, self::PUBLIC_DOMAINS, true)
            || preg_match(self::PUBLIC_DOMAIN_PATTERN, $domain) === 1;
    }
}
