<x-mail::message>
# Nieuw contactbericht

Er is een bericht verstuurd via het contactformulier op de website.

{{-- Raw HTML blocks, so the visitor's input is never interpreted as Markdown. Each value is free of line breaks (see ContactMessageMail::content()), so no blank line can end a block. --}}
<div><strong>Voornaam:</strong> {{ $senderFirstName }}<br><strong>Achternaam:</strong> {{ $senderLastName }}<br><strong>E-mail:</strong> {{ $senderEmail }}</div>

<div><strong>Bericht:</strong><br>{{ $messageHtml }}</div>

<div>Beantwoord deze e-mail om {{ $senderFullName }} direct te antwoorden.</div>
</x-mail::message>
