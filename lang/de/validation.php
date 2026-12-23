<?php

// Only the rules this app uses. Everything else falls back to English.
return [
    'boolean' => ':attribute muss ja oder nein sein.',
    'confirmed' => 'Die beiden Passwörter stimmen nicht überein.',
    'date_format' => ':attribute ist kein gültiges Datum.',
    'email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
    'exists' => 'Der gewählte Wert für :attribute ist ungültig.',
    'file' => ':attribute muss eine Datei sein.',
    'image' => ':attribute muss ein Bild sein.',
    'integer' => ':attribute muss eine ganze Zahl sein.',
    'max' => [
        'numeric' => ':attribute darf höchstens :max sein.',
        'file' => ':attribute darf höchstens :max KB gross sein.',
        'string' => ':attribute darf höchstens :max Zeichen haben.',
        'array' => ':attribute darf höchstens :max Einträge haben.',
    ],
    'min' => [
        'numeric' => ':attribute muss mindestens :min sein.',
        'file' => ':attribute muss mindestens :min KB gross sein.',
        'string' => ':attribute muss mindestens :min Zeichen haben.',
        'array' => ':attribute braucht mindestens :min Einträge.',
    ],
    'mimetypes' => ':attribute hat ein nicht unterstütztes Format.',
    'regex' => ':attribute hat ein ungültiges Format.',
    'required' => 'Bitte fülle das Feld :attribute aus.',
    'string' => ':attribute muss Text sein.',
    'unique' => ':attribute ist bereits vergeben.',
    'attributes' => ['email' => 'E-Mail', 'password' => 'Passwort', 'name' => 'Name'],
];
