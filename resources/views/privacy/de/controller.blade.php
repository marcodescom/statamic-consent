{{-- Controller and data protection officer (Art. 13 Abs. 1 lit. a and b DSGVO). Rendered only with name and address. --}}
<h{{ $h }}>Verantwortlicher</h{{ $h }}>
<p>Verantwortlich für die Verarbeitung Ihrer personenbezogenen Daten ist:</p>
<p>{{ $controller['name'] }}@foreach ($controller['address'] as $line)<br>{{ $line }}@endforeach</p>
@php
    $contact = array_filter([
        $controller['representative'] ? 'Vertreten durch: '.e($controller['representative']) : null,
        $controller['email'] ? 'E-Mail: <a href="mailto:'.e($controller['email']).'">'.e($controller['email']).'</a>' : null,
        $controller['phone'] ? 'Telefon: '.e($controller['phone']) : null,
    ]);
@endphp
@if ($contact !== [])
<p>{!! implode('<br>', $contact) !!}</p>
@endif
<h{{ $h + 1 }}>Datenschutzbeauftragter</h{{ $h + 1 }}>
@if ($officer)
@php
    $lines = array_filter(array_merge(
        [$officer['name'] ? e($officer['name']) : null],
        array_map('e', $officer['address']),
        [$officer['email'] ? 'E-Mail: <a href="mailto:'.e($officer['email']).'">'.e($officer['email']).'</a>' : null],
    ));
@endphp
<p>Unseren Datenschutzbeauftragten erreichen Sie unter:</p>
<p>{!! implode('<br>', $lines) !!}</p>
@else
<p>Einen Datenschutzbeauftragten haben wir nicht benannt. Bei Fragen zum Datenschutz wenden Sie sich an die oben genannten Kontaktdaten.</p>
@endif
