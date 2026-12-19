{{-- Hosting provider as processor (Art. 28 DSGVO). Rendered only with a provider name. --}}
<h{{ $h }}>Hosting</h{{ $h }}>
<p>Unsere Website und unsere Server betreiben wir bei der {{ $hosting['name'] }}@if ($hosting['address']), {{ $hosting['address'] }}@endif.@if ($hosting['location']) Die Server stehen in Rechenzentren in {{ $hosting['location'] }}.@endif Die {{ $hosting['name'] }} verarbeitet die Daten, die dabei anfallen, ausschließlich in unserem Auftrag und nach unseren Weisungen. Mit ihr haben wir einen Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO geschlossen.</p>
