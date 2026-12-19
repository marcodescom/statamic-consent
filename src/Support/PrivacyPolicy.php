<?php

namespace Marcodes\Consent\Support;

/**
 * Validated view of config("statamic.consent.privacy"): the optional privacy
 * policy sections rendered by {{ consent:privacy }}.
 *
 * Every section is off until a site lists it in privacy.sections. A section
 * whose required values are missing is not rendered; optional values that are
 * missing are left out of the text. Nothing ever renders a placeholder.
 */
class PrivacyPolicy
{
    public const SECTIONS = ['controller', 'hosting', 'server_management', 'website_logs', 'cookies', 'contact', 'account', 'documents', 'ai', 'mail', 'app_store', 'recipients', 'rights'];

    /** Languages with section texts (resources/views/privacy/<lang>/). */
    public const LANGUAGES = ['de'];

    /**
     * Provider facts kept in the addon, so every site states the same, checked
     * wording. A site picks one by key or passes its own array.
     */
    public const HOSTING_PRESETS = [
        'hetzner' => [
            'name' => 'Hetzner Online GmbH',
            'address' => 'Industriestr. 25, 91710 Gunzenhausen, Deutschland',
            'location' => 'Deutschland',
        ],
    ];

    /*
     * Anthropic, checked on 20.12.2026:
     * - Commercial Terms (effective 17.06.2025): customers residing in the EEA,
     *   Switzerland or the UK contract with Anthropic Ireland, Limited; "Anthropic
     *   may not train models on Customer Content from Services"; the DPA is
     *   incorporated by reference.
     * - Data Processing Addendum (effective 24.02.2025): Anthropic acts as
     *   processor; SCCs Module Two and/or Three; no mention of the DPF.
     * - Data Privacy Framework list (official API, active and inactive): no entry
     *   for Anthropic, so no adequacy sentence.
     * - Privacy policy (effective 10.12.2026): addresses below.
     * - Privacy center "How long do you store my organization's data" (01.07.2026):
     *   API inputs and outputs deleted within 30 days, longer when flagged for
     *   usage policy violations or required by law.
     */
    public const AI_PRESETS = [
        'anthropic' => [
            'name' => 'Anthropic Ireland, Limited',
            'address' => '6th Floor, South Bank House, Barrow Street, Dublin 4, D04 TR29, Irland',
            'parent_name' => 'Anthropic, PBC',
            'parent_address' => '548 Market St, PMB 90375, San Francisco, CA 94104, USA',
            'third_country' => 'USA',
            'dpf_certified' => false,
            'standard_contractual_clauses' => true,
            'retention_days' => 30,
            'no_training' => true,
            'privacy_url' => 'https://www.anthropic.com/legal/privacy',
        ],
    ];

    /*
     * Microsoft 365 (Exchange Online), as on gesynd.de. Checked on 20.12.2026:
     * Microsoft Corporation is an active participant of the EU-US Data Privacy
     * Framework (official list); the Microsoft Products and Services Data
     * Protection Addendum contains the standard contractual clauses.
     */
    public const MAIL_PRESETS = [
        'microsoft365' => [
            'name' => 'Microsoft Ireland Operations Limited',
            'address' => 'One Microsoft Place, South County Business Park, Leopardstown, Dublin 18, Irland',
            'parent_name' => 'Microsoft Corporation',
            'parent_address' => null,
            'third_country' => 'USA',
            'transfer_possible' => true,
            'dpf_certified' => true,
            'standard_contractual_clauses' => true,
        ],
    ];

    /*
     * Laravel Forge, as in the reviewed privacy text of MARCODES GmbH
     * (01.11.2026): Laravel Holdings Inc., USA, Data Processing Addendum under
     * Art. 28 DSGVO, certified under the EU-US Data Privacy Framework.
     */
    public const SERVER_MANAGEMENT_PRESETS = [
        'forge' => [
            'name' => 'Laravel Holdings Inc.',
            'service' => 'Laravel Forge',
            'country' => 'USA',
            'dpf_certified' => true,
        ],
    ];

    public const SUPERVISORY_AUTHORITY_PRESETS = [
        'baylda' => [
            'name' => 'Bayerisches Landesamt für Datenschutzaufsicht (BayLDA)',
            'address' => "Promenade 18\n91522 Ansbach",
            'url' => 'https://www.lda.bayern.de',
        ],
    ];

    /*
     * Google Analytics 4 as described by the cookies section, the same facts as
     * the reviewed privacy text of 02.11.2026 (Baustein Cookies und Google
     * Analytics): Google Ireland as processor (Google Ads Data Processing
     * Terms), Google LLC on the EU-US Data Privacy Framework list, cookies
     * "_ga" and "_ga_<id>" up to two years, data retention set to 14 months.
     */
    public const GOOGLE_ANALYTICS = [
        'name' => 'Google Ireland Limited',
        'address' => 'Gordon House, Barrow Street, Dublin 4, Irland',
        'retention_months' => 14,
        'privacy_url' => 'https://policies.google.com/privacy',
    ];

    private Settings $settings;

    public function __construct(private array $config = [], ?Settings $settings = null)
    {
        $this->settings = $settings ?? new Settings([]);
    }

    public static function fromConfig(): self
    {
        return new self((array) config('statamic.consent.privacy', []), Settings::fromConfig());
    }

    /**
     * Sections enabled in the config, in the order given there, limited to
     * the ones that have what they need.
     *
     * @return list<string>
     */
    public function sections(): array
    {
        $sections = [];

        foreach ((array) ($this->config['sections'] ?? []) as $section) {
            $section = is_string($section) ? strtolower(trim($section)) : '';
            if (in_array($section, self::SECTIONS, true) && ! in_array($section, $sections, true) && $this->renderable($section)) {
                $sections[] = $section;
            }
        }

        return $sections;
    }

    public function renderable(string $section): bool
    {
        return match ($section) {
            'controller' => $this->controller() !== null,
            'hosting' => $this->hosting() !== null,
            'ai' => $this->ai() !== null,
            'cookies' => $this->cookies() !== null,
            'server_management' => $this->serverManagement() !== null,
            'contact' => $this->contact() !== null,
            'recipients' => $this->recipients() !== [] || $this->enabled('app_store'),
            default => in_array($section, self::SECTIONS, true),
        };
    }

    /** Data for one section's view. */
    public function data(string $section): array
    {
        return match ($section) {
            'controller' => ['controller' => $this->controller(), 'officer' => $this->officer()],
            'rights' => ['authority' => $this->supervisoryAuthority(), 'hasController' => $this->controller() !== null],
            'hosting' => ['hosting' => $this->hosting()],
            'account' => ['account' => $this->account()],
            'documents' => [
                'documents' => $this->documents(),
                'ai' => in_array('ai', $this->sections(), true),
                'hostingLocation' => in_array('hosting', $this->sections(), true) ? $this->hosting()['location'] : null,
                'email' => $this->controller()['email'] ?? null,
            ],
            'ai' => ['ai' => $this->ai()],
            'mail' => ['mail' => $this->mail()],
            'app_store' => ['appStore' => $this->appStore()],
            'website_logs' => ['logs' => $this->websiteLogs()],
            'server_management' => ['management' => $this->serverManagement()],
            'cookies' => ['cookies' => $this->cookies()],
            'contact' => ['contact' => $this->contact(), 'documents' => $this->enabled('documents')],
            'recipients' => ['recipients' => $this->recipients(), 'appStore' => $this->enabled('app_store')],
            default => [],
        };
    }

    /** @return array{name: string, address: list<string>, representative: ?string, email: ?string, phone: ?string}|null */
    public function controller(): ?array
    {
        $config = (array) ($this->config['controller'] ?? []);
        $name = $this->string($config['name'] ?? null);
        $address = $this->lines($config['address'] ?? null);

        // A controller without name and postal address is not a valid notice.
        if ($name === null || $address === []) {
            return null;
        }

        return [
            'name' => $name,
            'address' => $address,
            'representative' => $this->string($config['representative'] ?? null),
            'email' => $this->email($config['email'] ?? null),
            'phone' => $this->string($config['phone'] ?? null),
        ];
    }

    /** @return array{name: ?string, email: ?string, address: list<string>}|null null: no officer appointed */
    public function officer(): ?array
    {
        $config = $this->config['data_protection_officer'] ?? null;

        if (! is_array($config)) {
            return null;
        }

        $officer = [
            'name' => $this->string($config['name'] ?? null),
            'email' => $this->email($config['email'] ?? null),
            'address' => $this->lines($config['address'] ?? null),
        ];

        // Something to reach the officer by is required.
        return $officer['email'] !== null || $officer['address'] !== [] ? $officer : null;
    }

    /** @return array{name: string, address: list<string>, url: ?string}|null */
    public function supervisoryAuthority(): ?array
    {
        $config = $this->preset($this->config['supervisory_authority'] ?? null, self::SUPERVISORY_AUTHORITY_PRESETS);
        $name = $this->string($config['name'] ?? null);

        if ($name === null) {
            return null;
        }

        return [
            'name' => $name,
            'address' => $this->lines($config['address'] ?? null),
            'url' => $this->url($config['url'] ?? null),
        ];
    }

    /** @return array{name: string, address: ?string, location: ?string}|null */
    public function hosting(): ?array
    {
        $config = $this->preset($this->config['hosting'] ?? null, self::HOSTING_PRESETS);
        $name = $this->string($config['name'] ?? null);

        if ($name === null) {
            return null;
        }

        return [
            'name' => $name,
            'address' => $this->string($config['address'] ?? null),
            'location' => $this->string($config['location'] ?? null),
        ];
    }

    /** @return array{app_name: ?string, name: bool, token_lifetime_days: ?int, log_retention_days: ?int, backup_retention_days: ?int} */
    public function account(): array
    {
        $config = (array) ($this->config['account'] ?? []);

        return [
            'app_name' => $this->string($config['app_name'] ?? null),
            'name' => (bool) ($config['name'] ?? true),
            'token_lifetime_days' => $this->days($config['token_lifetime_days'] ?? null),
            'log_retention_days' => $this->days($config['log_retention_days'] ?? null),
            'backup_retention_days' => $this->days($config['backup_retention_days'] ?? null),
        ];
    }

    /** @return array{processing_agreement: bool, soft_delete: bool, special_categories_basis: ?string} */
    public function documents(): array
    {
        $config = (array) ($this->config['documents'] ?? []);

        return [
            'processing_agreement' => (bool) ($config['processing_agreement'] ?? false),
            'soft_delete' => (bool) ($config['soft_delete'] ?? false),
            'special_categories_basis' => in_array($config['special_categories_basis'] ?? null, ['consent', 'legal_claims'], true) ? $config['special_categories_basis'] : null,
        ];
    }

    /**
     * @return array{name: string, address: ?string, parent_name: ?string, parent_address: ?string,
     *     third_country: ?string, dpf_certified: bool, standard_contractual_clauses: bool,
     *     retention_days: ?int, no_training: bool, web_search: bool, privacy_url: ?string}|null
     */
    public function ai(): ?array
    {
        $raw = (array) ($this->config['ai'] ?? []);
        $config = $this->preset($raw['provider'] ?? null, self::AI_PRESETS);
        // Site values on top of the preset, e.g. web_search.
        $config = array_merge($config, array_diff_key($raw, ['provider' => true]));
        $name = $this->string($config['name'] ?? null);

        if ($name === null) {
            return null;
        }

        return [
            'name' => $name,
            'address' => $this->string($config['address'] ?? null),
            'parent_name' => $this->string($config['parent_name'] ?? null),
            'parent_address' => $this->string($config['parent_address'] ?? null),
            'third_country' => $this->string($config['third_country'] ?? null),
            'transfer_possible' => (bool) ($config['transfer_possible'] ?? false),
            'dpf_certified' => (bool) ($config['dpf_certified'] ?? false),
            'standard_contractual_clauses' => (bool) ($config['standard_contractual_clauses'] ?? false),
            'retention_days' => $this->days($config['retention_days'] ?? null),
            'no_training' => (bool) ($config['no_training'] ?? false),
            'web_search' => (bool) ($config['web_search'] ?? false),
            'privacy_url' => $this->url($config['privacy_url'] ?? null),
        ];
    }

    /**
     * @return array{name: ?string, address: ?string, parent_name: ?string, parent_address: ?string,
     *     third_country: ?string, transfer_possible: bool, dpf_certified: bool, standard_contractual_clauses: bool}
     */
    public function mail(): array
    {
        $raw = (array) ($this->config['mail'] ?? []);
        $config = array_merge($this->preset($raw['provider'] ?? null, self::MAIL_PRESETS), array_diff_key($raw, ['provider' => true]));

        return [
            'name' => $this->string($config['name'] ?? null),
            'address' => $this->string($config['address'] ?? null),
            'parent_name' => $this->string($config['parent_name'] ?? null),
            'parent_address' => $this->string($config['parent_address'] ?? null),
            'third_country' => $this->string($config['third_country'] ?? null),
            'transfer_possible' => (bool) ($config['transfer_possible'] ?? false),
            'dpf_certified' => (bool) ($config['dpf_certified'] ?? false),
            'standard_contractual_clauses' => (bool) ($config['standard_contractual_clauses'] ?? false),
        ];
    }

    /** @return array{app_name: ?string, testflight: bool} */
    public function appStore(): array
    {
        $config = (array) ($this->config['app_store'] ?? []);

        return [
            'app_name' => $this->string($config['app_name'] ?? null) ?? $this->account()['app_name'],
            'testflight' => (bool) ($config['testflight'] ?? false),
        ];
    }

    /** @return array{retention_days: ?int, redirects_and_errors_only: bool} */
    public function websiteLogs(): array
    {
        $config = (array) ($this->config['website_logs'] ?? []);

        return [
            'retention_days' => $this->days($config['retention_days'] ?? null),
            // The site's own server block has access_log off: only redirects and errors are logged.
            'redirects_and_errors_only' => (bool) ($config['redirects_and_errors_only'] ?? false),
        ];
    }

    /** @return array{name: string, service: ?string, country: ?string, dpf_certified: bool, standard_contractual_clauses: bool}|null */
    public function serverManagement(): ?array
    {
        $config = $this->preset($this->config['server_management'] ?? null, self::SERVER_MANAGEMENT_PRESETS);
        $name = $this->string($config['name'] ?? null);

        if ($name === null) {
            return null;
        }

        return [
            'name' => $name,
            'service' => $this->string($config['service'] ?? null),
            'country' => $this->string($config['country'] ?? null),
            'dpf_certified' => (bool) ($config['dpf_certified'] ?? false),
            'standard_contractual_clauses' => (bool) ($config['standard_contractual_clauses'] ?? false),
        ];
    }

    /**
     * What this site really stores in the browser: the framework's session and
     * XSRF cookies (unless switched off), the consent choice in localStorage
     * when the banner is in use, and Google Analytics when statistics are in use.
     * Null when there is nothing to describe.
     *
     * @return array{session_cookies: bool, session_cookie: ?string, session_lifetime: ?string,
     *     banner: bool, storage_key: string, max_age: string, statistics: bool, media: bool,
     *     google_signals: bool, ad_personalization: bool, enhanced_measurement: bool,
     *     google: array<string, mixed>}|null
     */
    public function cookies(): ?array
    {
        $config = (array) ($this->config['cookies'] ?? []);
        $sessionCookies = (bool) ($config['session_cookies'] ?? true);
        $banner = $this->settings->active();

        if (! $sessionCookies && ! $banner) {
            return null;
        }

        $name = $this->string(config('session.cookie'));

        return [
            'session_cookies' => $sessionCookies,
            'static_cache' => (bool) ($config['static_cache'] ?? false),
            'session_cookie' => $name !== null && preg_match('/^[A-Za-z0-9_.-]+$/', $name) ? $name : null,
            'session_lifetime' => $this->duration((int) config('session.lifetime', 120)),
            'banner' => $banner,
            'storage_key' => $this->settings->storageKey(),
            'max_age' => $this->settings->maxAgeDays() === 365 ? 'zwölf Monaten' : $this->settings->maxAgeDays().' Tagen',
            'statistics' => $this->settings->statisticsInUse(),
            'media' => $this->settings->mediaInUse(),
            'google_signals' => $this->settings->googleSignals(),
            'ad_personalization' => $this->settings->adPersonalizationSignals(),
            'enhanced_measurement' => (bool) ($config['enhanced_measurement'] ?? true),
            'google' => self::GOOGLE_ANALYTICS,
        ];
    }

    /**
     * Contact by e-mail (and phone). Needs an address to write to: contact.email
     * or the controller's e-mail.
     *
     * @return array{email: string, phone: ?string, mailbox: ?array, mailbox_described: bool}|null
     */
    public function contact(): ?array
    {
        $config = (array) ($this->config['contact'] ?? []);
        $email = $this->email($config['email'] ?? null) ?? ($this->controller()['email'] ?? null);

        if ($email === null) {
            return null;
        }

        $phone = ($config['phone'] ?? false) === true ? ($this->controller()['phone'] ?? null) : $this->string($config['phone'] ?? null);
        $mailbox = $this->provider($config['mailbox'] ?? null, self::MAIL_PRESETS);
        $mail = $this->enabled('mail') ? $this->mail() : null;

        return [
            'email' => $email,
            'phone' => $phone,
            'mailbox' => $mailbox,
            // The mail section already names this provider with its transfer details.
            'mailbox_described' => $mailbox !== null && $mail !== null && $mail['name'] === $mailbox['name'],
        ];
    }

    /**
     * Processors named in the enabled sections, each with its purpose, plus
     * Google when statistics are in use. Apple is mentioned separately in the
     * view (independent controller, not a processor).
     *
     * @return list<array{name: string, purpose: string, consent: bool}>
     */
    public function recipients(): array
    {
        $list = [];
        $add = function (?string $name, string $purpose, bool $consent = false) use (&$list) {
            if ($name === null) {
                return;
            }
            foreach ($list as $i => $entry) {
                if ($entry['name'] === $name && $entry['consent'] === $consent) {
                    $list[$i]['purpose'] = $entry['purpose'] === $purpose ? $purpose : $entry['purpose'].' und '.$purpose;

                    return;
                }
            }
            $list[] = ['name' => $name, 'purpose' => $purpose, 'consent' => $consent];
        };

        if ($this->enabled('hosting')) {
            $add($this->hosting()['name'], 'das Hosting');
        }
        if ($this->enabled('server_management')) {
            $add($this->serverManagement()['name'], 'die Verwaltung unseres Servers');
        }
        if ($this->enabled('ai')) {
            $add($this->ai()['name'], 'die KI-Verarbeitung');
        }
        if ($this->enabled('mail')) {
            $add($this->mail()['name'], 'den E-Mail-Versand');
        }
        if ($this->enabled('contact')) {
            $add($this->contact()['mailbox']['name'] ?? null, 'unser E-Mail-Postfach');
        }
        if ($this->enabled('cookies') && $this->cookies()['statistics']) {
            $add(self::GOOGLE_ANALYTICS['name'], 'die Statistik', true);
        }

        return $list;
    }

    /** True when a section is listed in the config and has what it needs (recipients excluded to avoid recursion). */
    private function enabled(string $section): bool
    {
        if (! in_array($section, (array) ($this->config['sections'] ?? []), true)) {
            return false;
        }

        return $section === 'recipients' || $this->renderable($section);
    }

    /** Provider facts from a preset key or an array; null without a name. */
    private function provider(mixed $value, array $presets): ?array
    {
        $config = $this->preset($value, $presets);
        $name = $this->string($config['name'] ?? null);

        if ($name === null) {
            return null;
        }

        return [
            'name' => $name,
            'address' => $this->string($config['address'] ?? null),
            'parent_name' => $this->string($config['parent_name'] ?? null),
            'parent_address' => $this->string($config['parent_address'] ?? null),
            'third_country' => $this->string($config['third_country'] ?? null),
            'transfer_possible' => (bool) ($config['transfer_possible'] ?? false),
            'dpf_certified' => (bool) ($config['dpf_certified'] ?? false),
            'standard_contractual_clauses' => (bool) ($config['standard_contractual_clauses'] ?? false),
        ];
    }

    /** "zwei Stunden", "90 Minuten", "einer Stunde": for "nach ... ohne Aktivität". */
    private function duration(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        $words = [1 => 'einer', 2 => 'zwei', 3 => 'drei', 4 => 'vier', 5 => 'fünf', 6 => 'sechs', 7 => 'sieben', 8 => 'acht', 9 => 'neun', 10 => 'zehn', 11 => 'elf', 12 => 'zwölf'];

        if ($minutes % 60 === 0) {
            $hours = intdiv($minutes, 60);

            return ($words[$hours] ?? (string) $hours).' '.($hours === 1 ? 'Stunde' : 'Stunden');
        }

        return $minutes.' Minuten';
    }

    private function preset(mixed $value, array $presets): array
    {
        if (is_string($value)) {
            return $presets[strtolower(trim($value))] ?? [];
        }

        return is_array($value) ? $value : [];
    }

    private function string(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** @return list<string> */
    private function lines(mixed $value): array
    {
        $lines = is_array($value) ? $value : (is_string($value) ? preg_split('/\R/', $value) : []);

        return array_values(array_filter(
            array_map(fn ($line) => is_string($line) ? trim($line) : '', $lines),
            fn ($line) => $line !== ''
        ));
    }

    private function email(mixed $value): ?string
    {
        $value = $this->string($value);

        return $value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : null;
    }

    private function url(mixed $value): ?string
    {
        $value = $this->string($value);

        return $value !== null && preg_match('#^https://[^\s"<>]+$#i', $value) ? $value : null;
    }

    private function days(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
