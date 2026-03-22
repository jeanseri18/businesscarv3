<x-mail::message>
# Réinitialisation de mot de passe

Bonjour,

Vous recevez cet email car nous avons reçu une demande de réinitialisation de mot de passe pour votre compte **Africa Business Card**.

Votre code de réinitialisation est le suivant :

<x-mail::panel>
# {{ $code }}
</x-mail::panel>

Si vous n'avez pas demandé de réinitialisation de mot de passe, aucune autre action n'est requise.

Merci,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
