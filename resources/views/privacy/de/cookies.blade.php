{{-- What the site stores in the browser: framework session and XSRF cookies, the consent choice
     (only when the banner is in use) and Google Analytics (only with a measurement id). --}}
@php
    $settingsLink = e(__('statamic-consent::banner.settings_link', [], 'de'));
    $accept = e(__('statamic-consent::banner.accept', [], 'de'));
    $reject = e(__('statamic-consent::banner.reject', [], 'de'));
    $statisticsLabel = e(__('statamic-consent::banner.statistics_label', [], 'de'));
    $google = $cookies['google'];
    $stored = array_filter([$cookies['session_cookies'] ? 'dieser Cookies' : null, $cookies['banner'] ? 'Ihrer Auswahl' : null]);
@endphp
<h{{ $h }}>Cookies und vergleichbare Technologien</h{{ $h }}>
<p>Cookies sind kleine Textdateien, die Ihr Browser auf Ihrem Gerät speichert. @if ($cookies['banner']) Vergleichbar damit ist der lokale Speicher Ihres Browsers (localStorage).@endif @if ($cookies['statistics']) Wir unterscheiden technisch notwendige Speicherungen, für die keine Einwilligung nötig ist, und Statistik-Cookies, die nur mit Ihrer Einwilligung gesetzt werden.@endif</p>
<h{{ $h + 1 }}>Technisch notwendig</h{{ $h + 1 }}>
@if ($cookies['session_cookies'])
@if ($cookies['static_cache'])
<p>Die Seiten dieser Website liefert unser Server aus einem Zwischenspeicher aus, der für alle Besucher gleich ist. Nur bei Seiten, die ausnahmsweise nicht aus dem Zwischenspeicher kommen, etwa einer Fehlerseite, setzt der Server technisch notwendige Cookies:</p>
@else
<p>Beim Aufruf dieser Website kann unser Server technisch notwendige Cookies setzen:</p>
@endif
<ul>
<li>„XSRF-TOKEN“: schützt die Website vor missbräuchlichen Anfragen von fremden Websites (Schutz vor sogenannten Cross-Site-Request-Forgery-Angriffen).</li>
<li>{{ $cookies['session_cookie'] ? '„'.$cookies['session_cookie'].'“ (Sitzungs-Cookie)' : 'Sitzungs-Cookie' }}: ordnet Ihre Anfragen während eines Besuchs einer Sitzung auf dem Server zu, damit diese Schutzfunktion arbeiten kann.</li>
</ul>
<p>Beide Cookies enthalten nur eine zufällige, verschlüsselte Kennung, keine Angaben wie Name oder E-Mail-Adresse.@if ($cookies['session_lifetime']) Sie werden nach {{ $cookies['session_lifetime'] }} ohne Aktivität ungültig. Die zugehörigen Sitzungsdaten auf dem Server löschen wir danach regelmäßig automatisch.@endif</p>
@endif
@if ($cookies['banner'])
<p>Ihre Auswahl im Cookie-Hinweis speichern wir im lokalen Speicher Ihres Browsers unter dem Namen „{{ $cookies['storage_key'] }}“: zu welchen Kategorien wir Sie gefragt haben, Ihre Auswahl, die Version des Hinweises und den Zeitpunkt Ihrer Auswahl. Diese Angabe speichern wir nicht auf unserem Server. Nach {{ $cookies['max_age'] }} oder wenn sich der Hinweis ändert, fragen wir Sie erneut.</p>
@endif
<p>Das Speichern {{ implode(' und ', $stored) }} ist nach § 25 Abs. 2 Nr. 2 TDDDG ohne Einwilligung zulässig, weil {{ count($stored) > 1 || $cookies['session_cookies'] ? 'sie' : 'es' }} für den von Ihnen gewünschten Dienst unbedingt erforderlich {{ count($stored) > 1 || $cookies['session_cookies'] ? 'sind' : 'ist' }}. Rechtsgrundlage für die damit verbundene Verarbeitung ist Art. 6 Abs. 1 lit. f DSGVO. Unser berechtigtes Interesse liegt {{ implode(' und ', array_filter([$cookies['session_cookies'] ? 'im sicheren Betrieb der Website' : null, $cookies['banner'] ? 'darin, Ihre Auswahl zu beachten' : null])) }}. Sie können {{ $cookies['banner'] ? 'Cookies und den lokalen Speicher' : 'Cookies' }} in Ihrem Browser jederzeit löschen oder blockieren. Die Website lässt sich dann weiter lesen{{ $cookies['banner'] ? ', der Cookie-Hinweis erscheint aber erneut' : '' }}.</p>
@if ($cookies['statistics'])
<h{{ $h + 1 }}>Statistik (nur mit Ihrer Einwilligung)</h{{ $h + 1 }}>
<p>Nur wenn Sie im Cookie-Hinweis „{!! $accept !!}“ wählen oder in den Einstellungen „{!! $statisticsLabel !!}“ erlauben, wird Google Analytics geladen und setzt die Cookies „_ga“ und „_ga_“ gefolgt von einer Kennung unserer Website. Sie unterscheiden Besucher voneinander und speichern den Stand Ihres Besuchs. Ihre Einwilligung ist freiwillig. Ohne sie können Sie die Website ohne Einschränkungen nutzen.</p>
<h{{ $h + 1 }}>Google Analytics</h{{ $h + 1 }}>
<p>Wenn Sie eingewilligt haben, nutzen wir auf dieser Website Google Analytics 4, einen Webanalysedienst der {{ $google['name'] }}, {{ $google['address'] }} („Google“). Ohne Ihre Einwilligung wird Google Analytics nicht geladen, und Ihr Browser baut keine Verbindung zu Google auf.</p>
<p><strong>Zweck und Daten:</strong> Wir möchten verstehen, wie unsere Website genutzt wird, um Inhalte und Angebote zu verbessern. Google Analytics erfasst dafür zum Beispiel aufgerufene Seiten, Zeitpunkt und Dauer des Besuchs, die Seite, von der Sie kommen, den ungefähren Standort (Land, Region, Stadt), Spracheinstellung, Gerätetyp, Betriebssystem, Browser und Bildschirmgröße.</p>
@if ($cookies['enhanced_measurement'])
<p><strong>Erweiterte Messfunktionen:</strong> Zusätzlich erfasst Google Analytics automatisch, wie weit Sie eine Seite nach unten scrollen, Klicks auf Links zu anderen Websites, Downloads von Dateien, Suchanfragen in einer Suchfunktion dieser Website (falls vorhanden) und ob Sie ein Formular beginnen oder absenden. Was Sie in ein Formular eingeben, wird dabei nicht an Google übertragen.</p>
@endif
@if ($cookies['google_signals'])
<p><strong>Google-Signale:</strong> Wir haben die Google-Signale aktiviert. Sind Sie in Ihrem Google-Konto angemeldet und haben Sie dort personalisierte Werbung zugelassen, verknüpft Google die Daten Ihres Besuchs mit Ihrem Google-Konto. So erhalten wir zusammengefasste Angaben zu Alter, Geschlecht und Interessen unserer Besucher und sehen, wie die Website über mehrere Geräte hinweg genutzt wird. Wir sehen dabei nur zusammengefasste Berichte, keine Angaben zu einzelnen Personen. Google zeigt solche Werte erst ab einer Mindestzahl von Besuchern an.@unless ($cookies['ad_personalization']) Für Werbung nutzen wir die Daten nicht: Remarketing und personalisierte Anzeigen sind ausgeschaltet.@endunless Ob Google Ihre Daten so verknüpfen darf, legen Sie in Ihrem Google-Konto unter „Mein Werbecenter“ fest (<a href="https://myadcenter.google.com">myadcenter.google.com</a>).</p>
@else
<p><strong>Google-Signale:</strong> Die Google-Signale sind ausgeschaltet. Google verknüpft die Daten Ihres Besuchs nicht mit Ihrem Google-Konto.@unless ($cookies['ad_personalization']) Werbefunktionen, Remarketing und personalisierte Anzeigen nutzen wir nicht.@endunless</p>
@endif
<p><strong>IP-Adresse:</strong> Nach Angaben von Google speichert Google Analytics 4 keine IP-Adressen. Bei Zugriffen aus der EU verwendet Google Ihre IP-Adresse auf Servern in der EU nur kurz, um daraus den ungefähren Standort abzuleiten, und verwirft sie, bevor die Daten an Google Analytics weitergeleitet werden.</p>
<p><strong>Cookies und Speicherdauer:</strong> Google Analytics setzt die Cookies „_ga“ und „_ga_“ gefolgt von einer Kennung unserer Website. Sie bleiben bis zu zwei Jahre nach Ihrem letzten Besuch gespeichert. Die Daten zu einzelnen Besuchern und Ereignissen werden in Google Analytics nach {{ $google['retention_months'] }} Monaten automatisch gelöscht. Zusammengefasste Berichte ohne Bezug zu einzelnen Besuchern können länger erhalten bleiben.</p>
<p><strong>Rechtsgrundlage:</strong> Das Speichern und Auslesen von Informationen auf Ihrem Gerät erfolgt auf Grundlage Ihrer Einwilligung nach § 25 Abs. 1 TDDDG, die weitere Verarbeitung Ihrer Daten auf Grundlage Ihrer Einwilligung nach Art. 6 Abs. 1 lit. a DSGVO.</p>
<p><strong>Auftragsverarbeitung und Übermittlung in die USA:</strong> Für Google Analytics haben wir mit Google einen Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO geschlossen (Google Ads Data Processing Terms).@if ($cookies['google_signals']) Für die Verknüpfung mit Ihrem Google-Konto ist Google selbst verantwortlich; dafür gelten Ihre Einstellungen im Google-Konto und die Datenschutzerklärung von Google.@endif Eine Übermittlung von Daten an die Google LLC in den USA ist nicht ausgeschlossen. Die Google LLC ist nach dem EU-US Data Privacy Framework zertifiziert. Für Übermittlungen an die Google LLC besteht damit ein Angemessenheitsbeschluss der EU-Kommission (Art. 45 DSGVO). Zusätzlich hat Google die Standardvertragsklauseln der EU-Kommission vereinbart (Art. 46 Abs. 2 lit. c DSGVO).</p>
<p><strong>Widerruf:</strong> Sie können Ihre Einwilligung jederzeit mit Wirkung für die Zukunft widerrufen. Klicken Sie dazu am Ende jeder Seite auf „{!! $settingsLink !!}“ und wählen Sie „{!! $reject !!}“ oder entfernen Sie in den Einstellungen den Haken bei „{!! $statisticsLabel !!}“. Google Analytics wird dann nicht mehr geladen, und die Cookies von Google Analytics für diese Website werden gelöscht. Die Rechtmäßigkeit der Verarbeitung bis zum Widerruf bleibt davon unberührt.</p>
<p>Weitere Informationen finden Sie in der Datenschutzerklärung von Google: <a href="{{ $google['privacy_url'] }}">policies.google.com/privacy</a></p>
@endif
