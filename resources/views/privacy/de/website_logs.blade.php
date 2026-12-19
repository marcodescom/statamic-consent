{{-- Server log files of website visits on the hosting server (Art. 6 Abs. 1 lit. f DSGVO). --}}
<h{{ $h }}>Besuch der Website</h{{ $h }}>
<p>Beim Aufruf dieser Website überträgt Ihr Browser technisch bedingt Angaben an unseren Webserver.@if ($logs['redirects_and_errors_only']) Unser Webserver speichert sie nur bei Weiterleitungen, zum Beispiel von http auf https oder auf die Adresse mit www, und bei technischen Fehlern in Protokolldateien (Server-Logfiles):@else Der Webserver kann sie automatisch in Protokolldateien (Server-Logfiles) speichern:@endif</p>
<ul>
<li>IP-Adresse des anfragenden Geräts</li>
<li>Datum und Uhrzeit des Aufrufs</li>
<li>aufgerufene Seite oder Datei und Art der Anfrage</li>
<li>HTTP-Statuscode und übertragene Datenmenge</li>
<li>zuvor besuchte Seite (Referrer), sofern Ihr Browser sie übermittelt</li>
<li>verwendeter Browser und Betriebssystem (User-Agent)</li>
</ul>
<p>Diese Angaben benötigen wir, um die Website auszuliefern, Fehler zu erkennen und die Sicherheit des Servers zu gewährleisten, zum Beispiel um Angriffe zu erkennen und abzuwehren. Wir führen sie nicht mit anderen Daten zusammen, werten sie nicht zu Marketingzwecken aus und erstellen keine Nutzerprofile.</p>
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO. Unser berechtigtes Interesse liegt im sicheren und fehlerfreien Betrieb der Website.@if ($logs['retention_days']) Die Protokolldateien werden spätestens nach {{ $logs['retention_days'] }} Tagen automatisch gelöscht.@else Wir löschen die Protokolldateien automatisch, sobald sie für diese Zwecke nicht mehr benötigt werden.@endif Daten, die wir zur Aufklärung eines konkreten Sicherheitsvorfalls benötigen, löschen wir, sobald der Vorfall abschließend geklärt ist.</p>
