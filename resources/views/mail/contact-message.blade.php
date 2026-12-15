<x-mail::message>
# Nieuw contactbericht

Er is een bericht verstuurd via het contactformulier op de website.

{{-- Raw HTML blocks, so the visitor's input is never interpreted as Markdown. --}}
<div><strong>Voornaam:</strong> {{ $firstName }}<br><strong>Achternaam:</strong> {{ $lastName }}<br><strong>E-mail:</strong> {{ $email }}</div>

<div><strong>Bericht:</strong><br>{!! nl2br(e($body), false) !!}</div>

<div>Beantwoord deze e-mail om {{ $fullName }} direct te antwoorden.</div>
</x-mail::message>
