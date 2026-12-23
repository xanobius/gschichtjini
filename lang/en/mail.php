<?php

return [
    'greeting' => 'Hello :name',
    'invitation' => [
        'subject' => 'Invitation to :app',
        'line' => 'An account at :app has been created for you. Set a password and start listening.',
        'action' => 'Set password',
        'expiry' => 'The link is valid for :days days.',
    ],
    'reset' => [
        'subject' => 'Reset your password',
        'line' => 'Use the following link to set a new password.',
        'action' => 'Set new password',
        'expiry' => 'The link is valid for :minutes minutes.',
        'ignore' => 'If you did not request this, there is nothing you need to do.',
    ],
];
