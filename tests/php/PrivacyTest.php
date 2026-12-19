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
        $this->assertSame('', trim($this->render(['sections' => ['imprint', 'nonsense', 5]])));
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

    /** The site of the app with the website sections added in 1.2.1. */
    private function websiteConfig(): array
    {
        $config = $this->fullConfig();
        $config['sections'] = ['controller', 'hosting', 'server_management', 'website_logs', 'cookies', 'contact', 'account', 'documents', 'ai', 'mail', 'app_store', 'recipients', 'rights'];
        $config['website_logs'] = ['retention_days' => 15];
        $config['server_management'] = 'forge';
        $config['contact'] = ['email' => 'hi@meingutesrechtapp.de', 'phone' => true, 'mailbox' => 'microsoft365'];

        return $config;
    }

    #[Test]
    public function the_new_sections_are_off_by_default_and_follow_the_config_order(): void
    {
        $html = $this->render($this->fullConfig());
        foreach (['Besuch der Website', 'Cookies und vergleichbare Technologien', 'Kontakt per E-Mail', 'Empfänger Ihrer Daten'] as $heading) {
            $this->assertStringNotContainsString($heading, $html);
        }

        $html = $this->render($this->websiteConfig());
        $positions = array_map(fn ($heading) => strpos($html, '<h2>'.$heading), ['Verantwortlicher', 'Hosting', 'Besuch der Website', 'Cookies und vergleichbare Technologien', 'Kontakt per E-Mail oder Telefon', 'Nutzerkonto', 'Empfänger Ihrer Daten', 'Ihre Rechte']);
        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);
    }

    #[Test]
    public function the_website_logs_section_lists_the_data_and_the_retention(): void
    {
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="website_logs" }}'));

        $this->assertStringContainsString('IP-Adresse des anfragenden Geräts', $text);
        $this->assertStringContainsString('(User-Agent)', $text);
        $this->assertStringContainsString('Art. 6 Abs. 1 lit. f DSGVO', $text);
        $this->assertStringContainsString('spätestens nach 15 Tagen automatisch gelöscht', $text);

        $this->assertStringContainsString('Der Webserver kann sie automatisch', $text);

        $config = $this->websiteConfig();
        $config['website_logs']['redirects_and_errors_only'] = true;
        $text = $this->text($this->render($config, '{{ consent:privacy sections="website_logs" }}'));
        $this->assertStringContainsString('Unser Webserver speichert sie nur bei Weiterleitungen, zum Beispiel von http auf https oder auf die Adresse mit www, und bei technischen Fehlern in Protokolldateien (Server-Logfiles):', $text);

        $text = $this->text($this->render(['sections' => ['website_logs']]));
        $this->assertStringContainsString('sobald sie für diese Zwecke nicht mehr benötigt werden', $text);
        $this->assertStringNotContainsString('Tagen', $text);
    }

    #[Test]
    public function the_cookies_section_without_a_measurement_id_names_only_the_session_cookies(): void
    {
        config(['session.cookie' => 'mein-gutes-recht-session', 'session.lifetime' => 120]);
        $html = $this->render($this->websiteConfig(), '{{ consent:privacy sections="cookies" }}');
        $text = $this->text($html);

        $this->assertStringContainsString('„XSRF-TOKEN“', $text);
        $this->assertStringContainsString('„mein-gutes-recht-session“ (Sitzungs-Cookie): ordnet', $text);
        $this->assertStringContainsString('nach zwei Stunden ohne Aktivität ungültig', $text);
        $this->assertStringContainsString('Das Speichern dieser Cookies ist nach § 25 Abs. 2 Nr. 2 TDDDG ohne Einwilligung zulässig, weil sie', $text);
        $this->assertStringContainsString('Die Website lässt sich dann weiter lesen.', $text);
        // No banner without a measurement id: nothing about a stored choice, Google or a settings link.
        $this->assertStringContainsString('Beim Aufruf dieser Website kann unser Server technisch notwendige Cookies setzen:', $text);
        foreach (['localStorage', 'Ihre Auswahl', 'Cookie-Hinweis', 'Google', '_ga', 'Cookie-Einstellungen', 'Statistik'] as $absent) {
            $this->assertStringNotContainsString($absent, $text);
        }
        $this->assertStringNotContainsString('[', $text);

        $config = $this->websiteConfig();
        $config['cookies'] = ['static_cache' => true];
        $text = $this->text($this->render($config, '{{ consent:privacy sections="cookies" }}'));
        $this->assertStringContainsString('Nur bei Seiten, die ausnahmsweise nicht aus dem Zwischenspeicher kommen, etwa einer Fehlerseite, setzt der Server technisch notwendige Cookies:', $text);

        config(['session.lifetime' => 90]);
        $this->assertStringContainsString('nach 90 Minuten ohne Aktivität', $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="cookies" }}')));

        // Session cookies switched off and no banner: nothing to say, the section is skipped.
        $config = $this->websiteConfig();
        $config['cookies'] = ['session_cookies' => false];
        $this->assertStringNotContainsString('Cookies und vergleichbare Technologien', $this->render($config));
    }

    #[Test]
    public function the_cookies_section_with_a_measurement_id_describes_the_choice_and_google_analytics(): void
    {
        config(['statamic.consent.google_analytics_id' => 'G-TEST000000', 'statamic.consent.storage_key' => 'marcodes_consent']);
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="cookies" }}'));

        $this->assertStringContainsString('unter dem Namen „marcodes_consent“', $text);
        $this->assertStringContainsString('Nach zwölf Monaten oder wenn sich der Hinweis ändert', $text);
        $this->assertStringContainsString('Das Speichern dieser Cookies und Ihrer Auswahl ist', $text);
        $this->assertStringContainsString('„Alle akzeptieren“', $text);
        $this->assertStringContainsString('Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Irland', $text);
        $this->assertStringContainsString('Wir haben die Google-Signale aktiviert.', $text);
        $this->assertStringContainsString('Remarketing und personalisierte Anzeigen sind ausgeschaltet', $text);
        $this->assertStringContainsString('nach 14 Monaten automatisch gelöscht', $text);
        $this->assertStringContainsString('§ 25 Abs. 1 TDDDG', $text);
        $this->assertStringContainsString('„Cookie-Einstellungen“ und wählen Sie „Alle ablehnen“', $text);
        $this->assertStringContainsString('„_ga“ und „_ga_“ gefolgt von einer Kennung unserer Website', $text);
        $this->assertStringContainsString('Ihre Einwilligung ist freiwillig.', $text);
        $this->assertStringContainsString('Vergleichbar damit ist der lokale Speicher Ihres Browsers (localStorage).', $text);
        $this->assertStringContainsString('Für die Verknüpfung mit Ihrem Google-Konto ist Google selbst verantwortlich', $text);

        config(['statamic.consent.google_analytics.google_signals' => false]);
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="cookies" }}'));
        $this->assertStringContainsString('Die Google-Signale sind ausgeschaltet.', $text);
        $this->assertStringNotContainsString('Mein Werbecenter', $text);

        // Banner without session cookies: only the stored choice.
        $config = $this->websiteConfig();
        $config['cookies'] = ['session_cookies' => false];
        $text = $this->text($this->render($config, '{{ consent:privacy sections="cookies" }}'));
        $this->assertStringNotContainsString('XSRF-TOKEN', $text);
        $this->assertStringContainsString('Das Speichern Ihrer Auswahl ist nach § 25 Abs. 2 Nr. 2 TDDDG ohne Einwilligung zulässig, weil es', $text);
    }

    #[Test]
    public function the_contact_section_names_the_address_the_mailbox_and_the_deletion(): void
    {
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="contact" }}'));

        $this->assertStringContainsString('Kontakt per E-Mail oder Telefon', $text);
        $this->assertStringContainsString('per E-Mail an hi@meingutesrechtapp.de schreiben oder unter +49 89 244 19 0 19 anrufen', $text);
        $this->assertStringContainsString('Art. 6 Abs. 1 lit. b DSGVO', $text);
        $this->assertStringContainsString('Art. 6 Abs. 1 lit. f DSGVO', $text);
        $this->assertStringContainsString('Für unser E-Mail-Postfach nutzen wir ebenfalls die Microsoft Ireland Operations Limited (siehe „E-Mail-Versand“).', $text);
        $this->assertStringContainsString('§ 257 HGB', $text);
        $this->assertStringContainsString('Senden Sie uns Dokumente zu Ihrem Fall daher bitte über die App', $text);

        // Without the mail section the mailbox provider is described in full.
        $text = $this->text($this->render(['sections' => ['contact'], 'controller' => ['name' => 'M', 'address' => 'A', 'email' => 'hi@example.com'], 'contact' => ['mailbox' => 'microsoft365']]));
        $this->assertStringContainsString('Kontakt per E-Mail Wenn Sie uns per E-Mail an hi@example.com schreiben, verarbeiten', $text);
        $this->assertStringContainsString('One Microsoft Place', $text);
        $this->assertStringContainsString('EU-US Data Privacy Framework', $text);
        $this->assertStringNotContainsString('Telefon', $text);
        $this->assertStringNotContainsString('Dokumente', $text, 'no app with documents');

        // No address to write to: skipped.
        $this->assertStringNotContainsString('Kontakt', $this->render(['sections' => ['contact']]));
    }

    #[Test]
    public function the_server_management_section_names_forge_and_the_transfer_basis(): void
    {
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="server_management" }}'));

        $this->assertStringContainsString('nutzen wir den Dienst Laravel Forge der Laravel Holdings Inc., USA.', $text);
        $this->assertStringContainsString('Art. 28 DSGVO', $text);
        $this->assertStringContainsString('EU-US Data Privacy Framework (Art. 45 DSGVO)', $text);
        $this->assertStringContainsString('Art. 6 Abs. 1 lit. f DSGVO', $text);

        $text = $this->text($this->render(['sections' => ['server_management'], 'server_management' => ['name' => 'Beispiel GmbH']]));
        $this->assertStringContainsString('nutzen wir einen Dienst der Beispiel GmbH. Der Dienst', $text);
        $this->assertStringNotContainsString('Data Privacy Framework', $text);

        $this->assertStringNotContainsString('Verwaltung des Servers', $this->render(['sections' => ['server_management']]));
    }

    #[Test]
    public function the_recipients_section_is_built_from_the_enabled_sections(): void
    {
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="recipients" }}'));

        $this->assertStringContainsString('in unserem Auftrag tätig sind: die Hetzner Online GmbH für das Hosting, die Laravel Holdings Inc. für die Verwaltung unseres Servers, die Anthropic Ireland, Limited für die KI-Verarbeitung und die Microsoft Ireland Operations Limited für den E-Mail-Versand und unser E-Mail-Postfach.', $text);
        $this->assertStringContainsString('Für den Download der App über den App Store ist Apple selbst verantwortlich', $text);
        $this->assertStringNotContainsString('Google', $text);

        config(['statamic.consent.google_analytics_id' => 'G-TEST000000']);
        $text = $this->text($this->render($this->websiteConfig(), '{{ consent:privacy sections="recipients" }}'));
        $this->assertStringContainsString('Wenn Sie eingewilligt haben, ist außerdem die Google Ireland Limited für die Statistik als Auftragsverarbeiter Empfänger.', $text);

        $text = $this->text($this->render(['sections' => ['hosting', 'recipients'], 'hosting' => 'hetzner']));
        $this->assertStringContainsString('tätig sind: die Hetzner Online GmbH für das Hosting.', $text);
        $this->assertStringNotContainsString('Apple', $text);

        // Nobody to name: skipped.
        $this->assertStringNotContainsString('Empfänger', $this->render(['sections' => ['recipients', 'rights']]));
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
            'website' => ['website'],
            'website with analytics' => ['analytics'],
            'minimal' => [['sections' => PrivacyPolicy::SECTIONS, 'controller' => ['name' => 'M', 'address' => 'A'], 'hosting' => ['name' => 'H'], 'ai' => ['name' => 'K']]],
        ];
    }

    #[Test]
    #[DataProvider('outputs')]
    public function the_output_has_no_placeholders_draft_notes_or_banned_words(array|string|null $config): void
    {
        if ($config === 'analytics') {
            config(['statamic.consent.google_analytics_id' => 'G-TEST000000']);
        }
        $html = $this->render(is_string($config) ? $this->websiteConfig() : ($config ?? $this->fullConfig()));
        $text = $this->text($html);

        $this->assertNotSame('', $text);
        $this->assertStringNotContainsString('[', $text);
        $this->assertStringNotContainsString('{{', $html);
        $this->assertStringNotContainsString('@if', $html);
        $this->assertStringNotContainsString('keine Cookies', $text);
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
