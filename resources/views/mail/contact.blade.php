<x-mail::message>
# Nova mensagem de contato

<x-mail::table>
| | |
|:--|:--|
| **Assunto** | {{ $subjectLabel }} |
| **Nome** | {{ $data['name'] }} |
| **Email** | {{ $data['email'] }} |
| **País** | {{ $countryName }} |
| **Tipo de usuário** | {{ $userTypeLabel }} |
| **Idioma do site** | {{ $siteLanguage }} |
</x-mail::table>

**Mensagem**

{!! nl2br(e($data['message'])) !!}

@if ($attachment)
Anexo: {{ $attachment['name'] }}
@endif

Para responder, é só responder este email.
</x-mail::message>
