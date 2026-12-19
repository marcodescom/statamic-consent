<?php

namespace Marcodes\Consent\Tests;

use Marcodes\Consent\Support\PrivacyPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class PrivacyTest extends TestCase
{
    /** Configuration of an app site with every section. */
    private function fullConfig(): array
    {
        return [
            'sections' => ['controller', 'hosting', 'account', 'documents', 'ai', 'mail', 'app_store', 'rights'],
            'controller' => [
                'name' => 'MARCODES GmbH',
                'address' => "Lena-Christ-Str. 2\n82031 Grünwald\nDeutschland",
                'representative' => 'Marco Hochmuth',
                'email' => 'hi@marcodes.com',
                'phone' => '+49 89 244 19 0 19',
            ],
            'supervisory_authority' => 'baylda',
            'hosting' => 'hetzner',
            'account' => ['app_name' => 'Mein gutes Recht', 'token_lifetime_days' => 90],
            'documents' => ['processing_agreement' => true, 'soft_delete' => true],
            'ai' => ['provider' => 'anthropic', 'web_search' => true],
            'mail' => ['provider' => 'microsoft365'],
            'app_store' => ['testflight' => true],
        ];
    }

    private function render(array $privacy, string $template = '{{ consent:privacy }}', string $lang = 'de'): string
    {
        $this->useLanguage($lang);
        config(['statamic.consent.privacy' => $privacy]);

        return $this->antlers($template);
    }

    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<br>', ' ', $html)))));
    }

    #[Test]
    public function the_privacy_template_stub_is_unchanged(): void
    {
        // Sites publish these files; 1.2.0 must not change them.
        $this->assertSame('c628aba7d7be5873ea12abe35dd67187081f70fbc801350401981f0e88d8bb60', hash_file('sha256', __DIR__.'/../../stubs/privacy/de.md'));
        $this->assertSame('ce2a2b65568fbb747aacd8211efec34ed0e35dc110f68e5c1bb103d93f63f56f', hash_file('sha256', __DIR__.'/../../stubs/privacy/en.md'));
    }

    #[Test]
    public function by_default_nothing_is_rendered_and_the_other_tags_are_unchanged(): void
    {
        $this->useLanguage('de');
        config(['statamic.consent.google_analytics_id' => 'G-TEST000000', 'statamic.consent.categories.media' => true]);
        $template = '{{ consent:head }}{{ consent:banner }}{{ consent:settings_link }}{{ consent:youtube id="dQw4w9WgXcQ" }}';

        $default = $this->antlers($template.'{{ consent:privacy }}');

        // The same page without the privacy config at all, as before 1.2.0.
        $config = config('statamic.consent');
        unset($config['privacy']);
        config(['statamic.consent' => $config]);
        $without = $this->antlers($template);

        $this->assertSame($without, $default);
        $this->assertSame([], config('statamic.consent.privacy.sections', []));
    }

    #[Test]
    public function an_empty_or_unknown_section_list_renders_nothing(): void
    {
        $this->assertSame('', trim($this->render([])));
        $this->assertSame('', trim($this->render(['sections' => ['cookies', 'nonsense', 5]])));
    }

    #[Test]
    public function every_section_renders_with_a_full_config(): void
    {
        $html = $this->render($this->fullConfig());

        foreach (['Verantwortlicher', 'Hosting', 'Nutzerkonto in der App Mein gutes Recht', 'Hochgeladene Dokumente und Fragen', 'KI-Verarbeitung', 'E-Mail-Versand', 'Download über den App Store', 'Ihre Rechte'] as $heading) {
            $this->assertMatchesRegularExpression('#<h2>'.preg_quote($heading, '#').'</h2>#', $html);
        }

        // Order follows the config.
        $this->assertLessThan(strpos($html, '<h2>Ihre Rechte</h2>'), strpos($html, '<h2>Verantwortlicher</h2>'));
    }

    #[Test]
    public function the_controller_section_lists_address_and_contact(): void
    {
        $html = $this->render($this->fullConfig(), '{{ consent:privacy sections="controller" }}');

        $this->assertStringContainsString('<p>MARCODES GmbH<br>Lena-Christ-Str. 2<br>82031 Grünwald<br>Deutschland</p>', $html);
        $this->assertStringContainsString('Vertreten durch: Marco Hochmuth<br>E-Mail: <a href="mailto:hi@marcodes.com">hi@marcodes.com</a><br>Telefon: +49 89 244 19 0 19', $html);
        $this->assertStringContainsString('<h3>Datenschutzbeauftragter</h3>', $html);
        $this->assertStringContainsString('Einen Datenschutzbeauftragten haben wir nicht benannt.', $html);
    }

    #[Test]
    public function an_appointed_officer_is_named(): void
    {
        $config = $this->fullConfig();
        $config['data_protection_officer'] = ['name' => 'Datenschutz Beispiel GmbH', 'email' => 'dsb@example.com'];

        $html = $this->render($config, '{{ consent:privacy sections="controller" }}');

        $this->assertStringContainsString('Unseren Datenschutzbeauftragten erreichen Sie unter:', $html);
        $this->assertStringContainsString('Datenschutz Beispiel GmbH<br>E-Mail: <a href="mailto:dsb@example.com">dsb@example.com</a>', $html);
        $this->assertStringNotContainsString('nicht benannt', $html);
    }

    #[Test]
    public function the_rights_section_names_the_authority_when_configured(): void
    {
        $text = $this->text($this->render($this->fullConfig(), '{{ consent:privacy sections="rights" }}'));

        foreach (['Art. 15 DSGVO', 'Art. 16 DSGVO', 'Art. 17 DSGVO', 'Art. 18 DSGVO', 'Art. 20 DSGVO', 'Art. 21 DSGVO', 'Art. 7 Abs. 3 DSGVO', 'Art. 77 DSGVO'] as $article) {
            $this->assertStringContainsString($article, $text);
        }
        $this->assertStringContainsString('Für uns zuständig ist: Bayerisches Landesamt für Datenschutzaufsicht (BayLDA) Promenade 18 91522 Ansbach www.lda.bayern.de', $text);
        $this->assertStringContainsString('formlose Nachricht an die oben genannten Kontaktdaten', $text);

        $config = ['sections' => ['rights']];
        $text = $this->text($this->render($config));
        $this->assertStringNotContainsString('zuständig ist', $text);
        $this->assertStringContainsString('formlose Nachricht an uns.', $text);
    }

    #[Test]
    public function the_hosting_section_uses_the_preset_or_own_values(): void
    {
        $text = $this->text($this->render($this->fullConfig(), '{{ consent:privacy sections="hosting" }}'));
        $this->assertStringContainsString('bei der Hetzner Online GmbH, Industriestr. 25, 91710 Gunzenhausen, Deutschland. Die Server stehen in Rechenzentren in Deutschland.', $text);
        $this->assertStringContainsString('Art. 28 DSGVO', $text);

        $text = $this->text($this->render(['sections' => ['hosting'], 'hosting' => ['name' => 'Beispiel GmbH']]));
        $this->assertStringContainsString('bei der Beispiel GmbH. Die Beispiel GmbH verarbeitet', $text);
        $this->assertStringNotContainsString('Rechenzentren', $text);
    }

    #[Test]
    public function the_account_section_describes_registration_tokens_deletion_and_logs(): void
    {
        $text = $this->text($this->render($this->fullConfig(), '{{ consent:privacy sections="account" }}'));

        $this->assertStringContainsString('Ihren Namen, Ihre E-Mail-Adresse und Ihr Passwort', $text);
        $this->assertStringContainsString('nur als Hashwert', $text);
        $this->assertStringContainsString('Bestätigungslink', $text);
        $this->assertStringContainsString('Ein Anmeldeschlüssel gilt 90 Tage', $text);
        $this->assertStringContainsString('§ 25 Abs. 2 Nr. 2 TDDDG', $text);
        $this->assertStringContainsString('Art. 6 Abs. 1 lit. b DSGVO', $text);
        $this->assertStringContainsString('Ihr Konto können Sie jederzeit in der App löschen.', $text);
        $this->assertStringContainsString('Art. 6 Abs. 1 lit. f DSGVO', $text);
        $this->assertStringContainsString('sobald sie für diese Zwecke nicht mehr benötigt werden', $text);
        $this->assertStringNotContainsString('Datensicherungen', $text);

        $text = $this->text($this->render(['sections' => ['account'], 'account' => ['name' => false, 'log_retention_days' => 14, 'backup_retention_days' => 7]]));
        $this->assertStringContainsString('Nutzerkonto in unserer App', $text);
        $this->assertStringContainsString('verarbeiten wir Ihre E-Mail-Adresse und Ihr Passwort', $text);
        $this->assertStringNotContainsString('Anmeldeschlüssel gilt', $text);
        $this->assertStringContainsString('nach spätestens 14 Tagen automatisch gelöscht', $text);
        $this->assertStringContainsString('bis zu 7 Tage enthalten', $text);
    }

    #[Test]
    public function the_documents_section_covers_third_parties_deletion_and_business_users(): void
    {
        $text = $this->text($this->render($this->fullConfig(), '{{ consent:privacy sections="documents" }}'));

        $this->assertStringContainsString('auf unseren Servern in Deutschland', $text);
        $this->assertStringContainsString('an unseren KI-Anbieter (siehe „KI-Verarbeitung“)', $text);
        $this->assertStringNotContainsString('trainieren', $text, 'said in the AI section');
        $this->assertStringContainsString('Daten anderer Personen', $text);
        $this->assertStringContainsString('Für die Antworten übermitteln wir auch diese Daten an unseren KI-Anbieter.', $text);
        $this->assertStringContainsString('Art. 14 Abs. 5 lit. b DSGVO', $text);
        $this->assertStringContainsString('Endgültig löschen wir sie mit Ihrem Nutzerkonto.', $text);
        $this->assertStringContainsString('Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO mit Ihnen schließen', $text);
        $this->assertStringContainsString('Schreiben Sie uns dazu an hi@marcodes.com.', $text);
        $this->assertStringNotContainsString('Art. 9', $text);

        $text = $this->text($this->render(['sections' => ['documents'], 'documents' => ['special_categories_basis' => 'consent']]));
        $this->assertStringContainsString('auf unseren Servern, damit', $text);
        $this->assertStringNotContainsString('KI-Anbieter', $text);
        $this->assertStringContainsString('Wir nutzen Ihre Inhalte nicht, um KI-Modelle zu trainieren.', $text);
        $this->assertStringContainsString('Löschen Sie einen Fall, löschen wir ihn mit allen Dokumenten, Fragen und Antworten.', $text);
        $this->assertStringNotContainsString('Nutzung für Ihr Unternehmen', $text);
        $this->assertStringContainsString('Art. 9 Abs. 2 lit. a DSGVO', $text);

        $text = $this->text($this->render(['sections' => ['documents'], 'documents' => ['special_categories_basis' => 'legal_claims']]));
        $this->assertStringContainsString('Art. 9 Abs. 2 lit. f DSGVO', $text);
        $this->assertStringNotContainsString('Einwilligung', $text);
    }

    #[Test]
    public function the_ai_section_states_only_the_checked_anthropic_facts(): void
    {
        $text = $this->text($this->render($this->fullConfig(), '{{ consent:privacy sections="ai" }}'));

        $this->assertStringContainsString('an unseren KI-Anbieter: Anthropic Ireland, Limited, 6th Floor, South Bank House, Barrow Street, Dublin 4, D04 TR29, Irland.', $text);
        $this->assertStringContainsString('als Auftragsverarbeiter', $text);
        $this->assertStringContainsString('bei der Anthropic, PBC, 548 Market St, PMB 90375, San Francisco, CA 94104, USA, statt. Dabei werden Daten in ein Land außerhalb der EU und des EWR übermittelt (USA).', $text);
        $this->assertStringContainsString('Für diesen Empfänger besteht kein Angemessenheitsbeschluss der EU-Kommission. Grundlage der Übermittlung sind deshalb die Standardvertragsklauseln der EU-Kommission (Art. 46 Abs. 2 lit. c DSGVO)', $text);
        $this->assertStringContainsString('Eine Kopie erhalten Sie auf Anfrage bei uns.', $text);
        $this->assertStringNotContainsString('ausschließlich', $text, 'the provider also keeps data for its own usage policy checks');
        $this->assertStringNotContainsString('Data Privacy Framework', $text, 'Anthropic is not on the DPF list');
        $this->assertStringContainsString('spätestens nach 30 Tagen', $text);
        $this->assertStringContainsString('nicht zum Training seiner KI-Modelle verwenden', $text);
        $this->assertStringContainsString('im Internet nach aktuellen Informationen', $text);
        $this->assertStringContainsString('Art. 22 DSGVO', $text);
        $this->assertStringContainsString('anthropic.com/legal/privacy', $text);
    }

    #[Test]
    public function the_ai_section_with_own_values_leaves_out_what_is_missing(): void
    {
        $text = $this->text($this->render(['sections' => ['ai'], 'ai' => ['name' => 'Beispiel KI GmbH']]));

        $this->assertStringContainsString('an unseren KI-Anbieter: Beispiel KI GmbH. Der Anbieter', $text);
        $this->assertStringNotContainsString('außerhalb der EU', $text);
        $this->assertStringNotContainsString('Tagen', $text);
        $this->assertStringNotContainsString('Training', $text);
        $this->assertStringNotContainsString('Internet', $text);
        $this->assertStringNotContainsString('Weitere Informationen', $text);

        $text = $this->text($this->render(['sections' => ['ai'], 'ai' => ['name' => 'X Inc.', 'third_country' => 'USA', 'dpf_certified' => true, 'standard_contractual_clauses' => true]]));
        $this->assertStringContainsString('Dabei werden Daten in ein Land außerhalb der EU und des EWR übermittelt (USA). Der Empfänger ist nach dem EU-US Data Privacy Framework zertifiziert.', $text);
        $this->assertStringContainsString('Zusätzlich gelten die Standardvertragsklauseln', $text);
    }

    #[Test]
    public function the_mail_section_works_with_and_without_a_provider(): void
    {
        $text = $this->text($this->render(['sections' => ['mail']]));
        $this->assertStringContainsString('über einen E-Mail-Server, den wir selbst oder ein Dienstleister in unserem Auftrag betreibt', $text);

        $text = $this->text($this->render(['sections' => ['mail'], 'mail' => ['name' => 'Beispiel Mail GmbH', 'address' => 'Musterweg 1, 12345 Berlin']]));
        $this->assertStringContainsString('nutzen wir die Beispiel Mail GmbH, Musterweg 1, 12345 Berlin.', $text);
        $this->assertStringNotContainsString('außerhalb der EU', $text);
        $this->assertStringNotContainsString('E-Mail-Server', $text);

        $text = $this->text($this->render(['sections' => ['mail'], 'mail' => ['provider' => 'microsoft365']]));
        $this->assertStringContainsString('nutzen wir die Microsoft Ireland Operations Limited, One Microsoft Place, South County Business Park, Leopardstown, Dublin 18, Irland.', $text);
        $this->assertStringContainsString('Eine Übermittlung von Daten an die Microsoft Corporation und damit in ein Land außerhalb der EU und des EWR (USA) ist nicht ausgeschlossen. Der Empfänger ist nach dem EU-US Data Privacy Framework zertifiziert.', $text);
        $this->assertStringContainsString('Zusätzlich gelten die Standardvertragsklauseln', $text);
    }

    #[Test]
    public function the_app_store_section_names_apple_and_optionally_testflight(): void
    {
        $text = $this->text($this->render($this->fullConfig(), '{{ consent:privacy sections="app_store" }}'));
        $this->assertStringContainsString('Die App Mein gutes Recht erhalten Sie über den App Store von Apple.', $text);
        $this->assertStringContainsString('Apple Distribution International Limited', $text);
        $this->assertStringContainsString('TestFlight', $text);

        $text = $this->text($this->render(['sections' => ['app_store']]));
        $this->assertStringContainsString('Unsere App erhalten Sie', $text);
        $this->assertStringNotContainsString('TestFlight', $text);
    }

    #[Test]
    public function sections_without_their_required_values_are_skipped(): void
    {
        $html = $this->render([
            'sections' => ['controller', 'hosting', 'ai', 'rights'],
            'controller' => ['name' => 'MARCODES GmbH', 'email' => 'hi@marcodes.com'],
            'hosting' => 'unknown-preset',
            'ai' => ['provider' => 'unknown-preset'],
        ]);

        $this->assertStringNotContainsString('Verantwortlicher', $html);
        $this->assertStringNotContainsString('<h2>Hosting</h2>', $html);
        $this->assertStringNotContainsString('KI-Verarbeitung', $html);
        $this->assertStringContainsString('<h2>Ihre Rechte</h2>', $html);
    }

    #[Test]
    public function missing_optional_values_leave_no_gaps(): void
    {
        $html = $this->render([
            'sections' => ['controller'],
            'controller' => ['name' => 'MARCODES GmbH', 'address' => ['Lena-Christ-Str. 2', '', '82031 Grünwald'], 'email' => 'not an address'],
            'data_protection_officer' => ['name' => 'Nur ein Name'],
        ]);

        $this->assertStringContainsString('<p>MARCODES GmbH<br>Lena-Christ-Str. 2<br>82031 Grünwald</p>', $html);
        $this->assertStringNotContainsString('E-Mail:', $html);
        $this->assertStringNotContainsString('Vertreten durch', $html);
        $this->assertStringContainsString('nicht benannt', $html, 'an officer without contact counts as none');
    }

    #[Test]
    public function the_tag_picks_orders_and_sets_heading_levels(): void
    {
        $html = $this->render($this->fullConfig(), '{{ consent:privacy sections="rights|controller|unknown|rights" heading="3" }}');

        $this->assertLessThan(strpos($html, '<h3>Verantwortlicher</h3>'), strpos($html, '<h3>Ihre Rechte</h3>'));
        $this->assertSame(1, substr_count($html, '<h3>Ihre Rechte</h3>'));
        $this->assertStringContainsString('<h4>Datenschutzbeauftragter</h4>', $html);
        $this->assertStringNotContainsString('<h2>', $html);

        // A section not enabled in the config is not rendered by the tag either.
        $config = $this->fullConfig();
        $config['sections'] = ['rights'];
        $this->assertStringNotContainsString('Verantwortlicher', $this->render($config, '{{ consent:privacy sections="controller|rights" }}'));
    }

    #[Test]
    public function other_languages_render_nothing(): void
    {
        $this->assertSame('', trim($this->render($this->fullConfig(), '{{ consent:privacy }}', 'en')));
    }

    #[Test]
    public function values_are_escaped(): void
    {
        $html = $this->render(['sections' => ['controller', 'hosting'], 'controller' => ['name' => '<script>x</script>', 'address' => 'A & B'], 'hosting' => ['name' => '"><b>']]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('A &amp; B', $html);
    }

    public static function outputs(): array
    {
        return [
            'full' => [null],
            'minimal' => [['sections' => PrivacyPolicy::SECTIONS, 'controller' => ['name' => 'M', 'address' => 'A'], 'hosting' => ['name' => 'H'], 'ai' => ['name' => 'K']]],
        ];
    }

    #[Test]
    #[DataProvider('outputs')]
    public function the_output_has_no_placeholders_draft_notes_or_banned_words(?array $config): void
    {
        $html = $this->render($config ?? $this->fullConfig());
        $text = $this->text($html);

        $this->assertNotSame('', $text);
        $this->assertStringNotContainsString('[', $text);
        $this->assertStringNotContainsString('{{', $html);
        $this->assertStringNotContainsString('<!--', $html);
        $this->assertDoesNotMatchRegularExpression('/VORLAGE|Platzhalter|prüfen und ergänzen|TODO/iu', $text);
        $this->assertDoesNotMatchRegularExpression('/[\x{2013}\x{2014}]/u', $text, 'no long dashes');
        $this->assertDoesNotMatchRegularExpression('/(:innen|\*innen|Innen\b|Nutzende|Besuchende|Mitarbeitende)/u', $text);
        $this->assertDoesNotMatchRegularExpression('/\b(einfach|natürlich|eben|doch|just)\b/iu', $text);
        $this->assertDoesNotMatchRegularExpression('/\bja\b/u', $text);
        $this->assertStringNotContainsString('setzt keine Cookies', $text);
        $this->assertDoesNotMatchRegularExpression('/ [.,]/u', $text, 'no space before punctuation');
        $this->assertDoesNotMatchRegularExpression('/\s{2,}/u', strip_tags($html) === '' ? '' : preg_replace('/\n\s*/', ' ', $text));
    }
}
