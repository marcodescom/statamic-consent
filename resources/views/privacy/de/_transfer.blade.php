{{-- Third-country transfer shared by the AI and mail sections. States only the bases set in the config. --}}
@php
    $parent = $recipient['parent_name'] ? e($recipient['parent_name']).($recipient['parent_address'] ? ', '.e($recipient['parent_address']).',' : '') : null;
    $country = e($recipient['third_country']);
    $sentences = [];
    if ($recipient['transfer_possible']) {
        $sentences[] = $parent
            ? "Eine Übermittlung von Daten an die {$parent} und damit in ein Land außerhalb der EU und des EWR ({$country}) ist nicht ausgeschlossen."
            : "Eine Übermittlung von Daten in ein Land außerhalb der EU und des EWR ({$country}) ist nicht ausgeschlossen.";
    } else {
        if ($parent) {
            $sentences[] = "Die Verarbeitung findet auch bei der {$parent} statt.";
        }
        $sentences[] = "Dabei werden Daten in ein Land außerhalb der EU und des EWR übermittelt ({$country}).";
    }
    if ($recipient['dpf_certified']) {
        $sentences[] = 'Der Empfänger ist nach dem EU-US Data Privacy Framework zertifiziert. Für diese Übermittlungen besteht damit ein Angemessenheitsbeschluss der EU-Kommission (Art. 45 DSGVO).';
    }
    if ($recipient['standard_contractual_clauses']) {
        $sentences[] = $recipient['dpf_certified']
            ? 'Zusätzlich gelten die Standardvertragsklauseln der EU-Kommission (Art. 46 Abs. 2 lit. c DSGVO).'
            : 'Für diesen Empfänger besteht kein Angemessenheitsbeschluss der EU-Kommission. Grundlage der Übermittlung sind deshalb die Standardvertragsklauseln der EU-Kommission (Art. 46 Abs. 2 lit. c DSGVO), die Teil des Vertrags zur Auftragsverarbeitung sind. Eine Kopie erhalten Sie auf Anfrage bei uns.';
    }
@endphp
{!! implode(' ', $sentences) !!}
