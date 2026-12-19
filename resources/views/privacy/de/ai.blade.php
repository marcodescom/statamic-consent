{{-- AI provider as processor, third-country transfer, retention and training. Rendered only with a provider name. --}}
<h{{ $h }}>KI-Verarbeitung</h{{ $h }}>
<p>Antworten und Auswertungen in der App erstellt ein KI-Modell. Dafür übermitteln wir Ihre Frage, die dafür nötigen Inhalte aus Ihrem Fall und Ihren Dokumenten sowie den bisherigen Gesprächsverlauf an unseren KI-Anbieter: {{ $ai['name'] }}@if ($ai['address']), {{ $ai['address'] }}@endif. Der Anbieter verarbeitet die Daten als Auftragsverarbeiter in unserem Auftrag, um die Antwort zu erzeugen. Grundlage ist ein Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO, der Teil unseres Vertrags mit dem Anbieter ist.</p>
@if ($ai['third_country'])
<p>@include('statamic-consent::privacy.de._transfer', ['recipient' => $ai])</p>
@endif
@if ($ai['retention_days'] || $ai['no_training'])
<p>@if ($ai['retention_days'])Nach eigenen Angaben löscht der Anbieter die übermittelten Inhalte und die Antworten spätestens nach {{ $ai['retention_days'] }} Tagen. Länger speichert er sie nur, wenn er einen Verstoß gegen seine Nutzungsrichtlinien prüfen muss oder ein Gesetz es verlangt.@endif @if ($ai['no_training'])Nach unserem Vertrag darf der Anbieter Ihre Inhalte nicht zum Training seiner KI-Modelle verwenden.@endif</p>
@endif
@if ($ai['web_search'])
<p>Für manche Antworten sucht der KI-Anbieter im Internet nach aktuellen Informationen. Die Suchbegriffe bildet das KI-Modell aus Ihrer Frage. Sie können daher Begriffe aus Ihrer Frage enthalten. Die Suche führt der KI-Anbieter in unserem Auftrag aus.</p>
@endif
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO: Ohne den KI-Anbieter können wir Ihnen keine Antworten und Auswertungen liefern. Das KI-Modell trifft keine Entscheidungen über Sie, die Ihnen gegenüber rechtliche Wirkung entfalten oder Sie in ähnlicher Weise erheblich beeinträchtigen (Art. 22 DSGVO). Es liefert Ihnen Informationen, die Sie selbst prüfen und bewerten.</p>
@if ($ai['privacy_url'])
<p>Weitere Informationen finden Sie in der Datenschutzerklärung des Anbieters: <a href="{{ $ai['privacy_url'] }}">{{ preg_replace('#^https://(www\.)?#', '', $ai['privacy_url']) }}</a></p>
@endif
