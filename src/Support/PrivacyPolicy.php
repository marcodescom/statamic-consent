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
    public const SECTIONS = ['controller', 'hosting', 'account', 'documents', 'ai', 'mail', 'app_store', 'rights'];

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

    public const SUPERVISORY_AUTHORITY_PRESETS = [
        'baylda' => [
            'name' => 'Bayerisches Landesamt für Datenschutzaufsicht (BayLDA)',
            'address' => "Promenade 18\n91522 Ansbach",
            'url' => 'https://www.lda.bayern.de',
        ],
    ];

    public function __construct(private array $config = [])
    {
    }

    public static function fromConfig(): self
    {
        return new self((array) config('statamic.consent.privacy', []));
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
