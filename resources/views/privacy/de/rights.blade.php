{{-- Rights of data subjects (Art. 15-21, Art. 7 Abs. 3, Art. 77 DSGVO). --}}
<h{{ $h }}>Ihre Rechte</h{{ $h }}>
<p>Sie haben im Rahmen der gesetzlichen Voraussetzungen folgende Rechte:</p>
<ul>
<li><strong>Auskunft</strong> über die von uns verarbeiteten Daten (Art. 15 DSGVO)</li>
<li><strong>Berichtigung</strong> unrichtiger Daten (Art. 16 DSGVO)</li>
<li><strong>Löschung</strong> Ihrer Daten (Art. 17 DSGVO)</li>
<li><strong>Einschränkung der Verarbeitung</strong> (Art. 18 DSGVO)</li>
<li><strong>Datenübertragbarkeit</strong> (Art. 20 DSGVO)</li>
<li><strong>Widerspruch</strong> gegen die Verarbeitung (Art. 21 DSGVO, siehe unten)</li>
<li><strong>Widerruf einer Einwilligung</strong> mit Wirkung für die Zukunft (Art. 7 Abs. 3 DSGVO). Die Rechtmäßigkeit der Verarbeitung bis zum Widerruf bleibt davon unberührt.</li>
</ul>
<p>Für die Ausübung Ihrer Rechte genügt eine formlose Nachricht an {{ $hasController ? 'die oben genannten Kontaktdaten' : 'uns' }}.</p>
<h{{ $h + 1 }}>Widerspruchsrecht nach Art. 21 DSGVO</h{{ $h + 1 }}>
<p>Soweit wir Ihre Daten auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO (berechtigtes Interesse) verarbeiten, haben Sie das Recht, aus Gründen, die sich aus Ihrer besonderen Situation ergeben, jederzeit Widerspruch gegen diese Verarbeitung einzulegen. Wir verarbeiten Ihre Daten dann nicht mehr, es sei denn, wir können zwingende schutzwürdige Gründe für die Verarbeitung nachweisen, die Ihre Interessen, Rechte und Freiheiten überwiegen, oder die Verarbeitung dient der Geltendmachung, Ausübung oder Verteidigung von Rechtsansprüchen.</p>
<h{{ $h + 1 }}>Beschwerderecht bei einer Aufsichtsbehörde</h{{ $h + 1 }}>
<p>Sie haben das Recht, sich bei einer Datenschutz-Aufsichtsbehörde zu beschweren (Art. 77 DSGVO), insbesondere in dem Mitgliedstaat Ihres Aufenthaltsorts, Ihres Arbeitsplatzes oder des Orts des mutmaßlichen Verstoßes.@if ($authority) Für uns zuständig ist:@endif</p>
@if ($authority)
@php
    $lines = array_merge(
        [e($authority['name'])],
        array_map('e', $authority['address']),
        $authority['url'] ? ['<a href="'.e($authority['url']).'">'.e(preg_replace('#^https://#', '', $authority['url'])).'</a>'] : [],
    );
@endphp
<p>{!! implode('<br>', $lines) !!}</p>
@endif
