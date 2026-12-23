<?php

return [
    'greeting' => 'Hallo :name',
    'invitation' => [
        'subject' => 'Einladung zu :app',
        'line' => 'Für dich wurde ein Konto bei :app eingerichtet. Lege ein Passwort fest und hör gleich los.',
        'action' => 'Passwort festlegen',
        'expiry' => 'Der Link ist :days Tage gültig.',
    ],
    'reset' => [
        'subject' => 'Passwort zurücksetzen',
        'line' => 'Über den folgenden Link kannst du ein neues Passwort festlegen.',
        'action' => 'Neues Passwort festlegen',
        'expiry' => 'Der Link ist :minutes Minuten gültig.',
        'ignore' => 'Falls du das nicht angefordert hast, musst du nichts tun.',
    ],
];
