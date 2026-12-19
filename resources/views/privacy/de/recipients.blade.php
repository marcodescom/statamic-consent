{{-- Overview of recipients, built from the enabled sections. --}}
@php
    $describe = fn (array $items) => array_map(fn ($r) => 'die '.e($r['name']).' für '.e($r['purpose']), array_values($items));
    $join = fn (array $items) => count($items) > 1 ? implode(', ', array_slice($items, 0, -1)).' und '.end($items) : (string) reset($items);
    $processors = $describe(array_filter($recipients, fn ($r) => ! $r['consent']));
    $consented = $describe(array_filter($recipients, fn ($r) => $r['consent']));
    $sentences = ['Wir geben Ihre Daten nur weiter, wenn das für die beschriebenen Zwecke erforderlich ist, wenn Sie eingewilligt haben oder wenn wir gesetzlich dazu verpflichtet sind.'];
    if ($processors !== []) {
        $sentences[] = 'Empfänger sind die oben genannten Dienstleister, die in unserem Auftrag tätig sind: '.$join($processors).'.';
    }
    if ($consented !== []) {
        $sentences[] = 'Wenn Sie eingewilligt haben, ist außerdem '.$join($consented).' als Auftragsverarbeiter Empfänger.';
    }
@endphp
<h{{ $h }}>Empfänger Ihrer Daten</h{{ $h }}>
<p>{!! implode(' ', $sentences) !!}</p>
@if ($appStore)
<p>Für den Download der App über den App Store ist Apple selbst verantwortlich (siehe „Download über den App Store“). Apple ist dabei kein Dienstleister in unserem Auftrag.</p>
@endif
<p>Wir verkaufen keine Daten und geben sie nicht zu Werbezwecken weiter.</p>
