{{-- Contact by e-mail (and phone): Art. 6 Abs. 1 lit. b or f DSGVO, mailbox provider, deletion. --}}
@php
    $mailto = '<a href="mailto:'.e($contact['email']).'">'.e($contact['email']).'</a>';
@endphp
<h{{ $h }}>Kontakt per E-Mail{{ $contact['phone'] ? ' oder Telefon' : '' }}</h{{ $h }}>
<p>Wenn Sie uns per E-Mail an {!! $mailto !!} schreiben{{ $contact['phone'] ? ' oder unter '.$contact['phone'].' anrufen' : '' }}, verarbeiten wir Ihre Angaben, zum Beispiel Ihren Namen, Ihre E-Mail-Adresse{{ $contact['phone'] ? ', Ihre Telefonnummer' : '' }} und den Inhalt Ihrer Nachricht, um Ihre Anfrage zu bearbeiten und zu beantworten.@if ($documents) E-Mails sind auf dem Übertragungsweg nicht durchgehend verschlüsselt. Senden Sie uns Dokumente zu Ihrem Fall daher bitte über die App und nicht per E-Mail.@endif</p>
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO, wenn Ihre Anfrage mit einem Vertrag zusammenhängt, etwa mit Ihrem Nutzerkonto, oder der Vorbereitung eines Vertrags dient. In allen anderen Fällen ist Rechtsgrundlage Art. 6 Abs. 1 lit. f DSGVO. Unser berechtigtes Interesse liegt in der Beantwortung der an uns gerichteten Anfragen.</p>
@if ($contact['mailbox'])
@if ($contact['mailbox_described'])
<p>Für unser E-Mail-Postfach nutzen wir ebenfalls die {{ $contact['mailbox']['name'] }} (siehe „E-Mail-Versand“). Sie verarbeitet die E-Mails in unserem Auftrag.</p>
@else
<p>Für unser E-Mail-Postfach nutzen wir die {{ $contact['mailbox']['name'] }}@if ($contact['mailbox']['address']), {{ $contact['mailbox']['address'] }}@endif. Sie verarbeitet die E-Mails in unserem Auftrag. Mit ihr haben wir einen Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO geschlossen.@if ($contact['mailbox']['third_country']) @include('statamic-consent::privacy.de._transfer', ['recipient' => $contact['mailbox']])@endif</p>
@endif
@endif
<p>Wir löschen Ihre Anfrage, sobald sie abschließend bearbeitet ist und keine weitere Aufbewahrung erforderlich ist. Ergibt sich aus der Anfrage ein Geschäftsverhältnis, bewahren wir die zugehörige Korrespondenz nach den gesetzlichen Aufbewahrungspflichten auf, in der Regel sechs Jahre für Handels- und Geschäftsbriefe (§ 257 HGB) und bis zu zehn Jahre für steuerlich relevante Unterlagen (§ 147 AO).</p>
