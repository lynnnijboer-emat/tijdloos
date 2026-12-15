<x-mail::message>
# Nieuw contactbericht

Er is een bericht verstuurd via het contactformulier op de website.

**Voornaam:** {{ $firstName }}<br>
**Achternaam:** {{ $lastName }}<br>
**E-mail:** {{ $email }}

**Bericht:**

{{-- Raw HTML block, so the visitor's text is never interpreted as Markdown. --}}
<div class="panel-content">{!! nl2br(e($body), false) !!}</div>

Beantwoord deze e-mail om {{ $fullName }} direct te antwoorden.
</x-mail::message>
