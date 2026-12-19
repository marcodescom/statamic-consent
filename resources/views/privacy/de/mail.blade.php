{{-- Transactional e-mails. Without a provider the sender is described without a name. --}}
<h{{ $h }}>E-Mail-Versand</h{{ $h }}>
<p>E-Mails, die zu Ihrem Nutzerkonto gehören, zum Beispiel zur Bestätigung Ihrer E-Mail-Adresse oder zum Zurücksetzen Ihres Passworts, senden wir an die E-Mail-Adresse, die Sie angegeben haben. Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO.</p>
@if ($mail['name'])
<p>Für den Versand nutzen wir die {{ $mail['name'] }}@if ($mail['address']), {{ $mail['address'] }}@endif. Sie verarbeitet Ihre E-Mail-Adresse, den Inhalt der E-Mail und technische Versanddaten, zum Beispiel Zeitpunkt und Zustellstatus, in unserem Auftrag. Mit ihr haben wir einen Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO geschlossen.</p>
@if ($mail['third_country'])
<p>@include('statamic-consent::privacy.de._transfer', ['recipient' => $mail])</p>
@endif
@else
<p>Die E-Mails versenden wir über einen E-Mail-Server, den wir selbst oder ein Dienstleister in unserem Auftrag betreibt. Dabei werden Ihre E-Mail-Adresse, der Inhalt der E-Mail und technische Versanddaten verarbeitet, zum Beispiel Zeitpunkt und Zustellstatus.</p>
@endif
