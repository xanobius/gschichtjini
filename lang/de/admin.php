<?php

return [
    'calendar' => 'Adventskalender', 'calendars' => 'Adventskalender',
    'audiobook' => 'Hörbuch', 'audiobooks' => 'Hörbücher',
    'user' => 'Benutzer', 'users' => 'Benutzer',
    'door' => 'Türchen', 'doors' => 'Türchen',
    'chapter' => 'Kapitel', 'chapters' => 'Kapitel',

    'title' => 'Titel', 'published' => 'Veröffentlicht', 'updated_at' => 'Geändert', 'duration' => 'Dauer', 'audio' => 'Audio',

    'general' => 'Allgemein',
    'subdomain' => 'Subdomain',
    'subdomain_help' => 'Kleinbuchstaben, Zahlen und Bindestriche. Die Subdomain muss auch beim Hoster eingerichtet sein.',
    'subdomain_invalid' => 'Nur Kleinbuchstaben, Zahlen und Bindestriche (nicht am Anfang oder Ende).',
    'subdomain_reserved' => 'Diese Subdomain ist reserviert.',
    'subdomain_taken' => 'Für diese Subdomain gibt es in diesem Jahr bereits einen Kalender.',
    'year' => 'Jahr',
    'year_help' => 'Die Türchen öffnen sich im Dezember dieses Jahres. Unter einer Subdomain erscheint der veröffentlichte Kalender mit dem höchsten Jahr.',
    'design' => 'Design',
    'theme' => 'Thema',
    'theme_help' => 'Beim Wechsel werden Farben, Schrift und Türchenstil auf die Vorgaben des Themas gesetzt.',
    'background_image' => 'Hintergrundbild',
    'color_background' => 'Hintergrund', 'color_door' => 'Türchen', 'color_accent' => 'Akzent', 'color_text' => 'Text',
    'font' => 'Schrift', 'door_style' => 'Türchenstil', 'shuffle' => 'Türchen mischen', 'intro' => 'Einleitungstext',
    'themes' => ['classic' => 'Klassisch', 'winter-night' => 'Winternacht', 'minimal' => 'Minimal'],
    'door_styles' => ['solid' => 'Deckend', 'framed' => 'Gerahmt', 'glass' => 'Glas'],
    'preview' => 'Vorschau', 'open_public' => 'Öffnen', 'duplicate' => 'Duplizieren', 'duplicated' => 'Kalender dupliziert',
    'filled_doors' => 'Gefüllte Türchen',

    'from_book' => 'Audio aus einem Hörbuch übernehmen (optional)',
    'fill_from_book' => 'Mit Hörbuch füllen',
    'fill_from_book_help' => 'Die ersten 24 Kapitel kommen der Reihe nach hinter die Türchen 1 bis 24, mit Titel und Audio.',
    'doors_filled' => ':count von :total Türchen gefüllt',

    'day' => 'Tag', 'text' => 'Text', 'image' => 'Bild', 'opens_at' => 'Öffnet am', 'content' => 'Inhalt',

    'author' => 'Autor:in', 'narrator' => 'Sprecher:in', 'description' => 'Beschreibung', 'cover' => 'Cover', 'slug' => 'URL-Name',
    'access' => 'Zugriff', 'access_help' => 'Nur diese Benutzer sehen das Hörbuch. Admins sehen immer alle.',
    'bulk_upload' => 'Mehrere Kapitel hochladen',
    'bulk_upload_help' => 'Jede Datei wird ein Kapitel, sortiert nach Dateiname.',
    'chapters_created' => ':count Kapitel erstellt',

    'name' => 'Name', 'email' => 'E-Mail', 'is_admin' => 'Admin',
    'is_admin_help' => 'Voller Zugriff auf diese Verwaltung und alle Hörbücher.',
    'user_books' => 'Freigeschaltete Hörbücher',
    'status' => 'Status', 'status_active' => 'Aktiv', 'status_invited' => 'Eingeladen', 'status_none' => 'Nicht eingeladen',
    'invite' => 'Einladung senden', 'invite_again' => 'Erneut einladen',
    'invite_sent' => 'Einladung an :email gesendet',
    'invite_failed' => 'Einladung konnte nicht gesendet werden',
    'invite_failed_body' => 'Der Benutzer ist gespeichert. Prüfe die Mail-Einstellungen und sende die Einladung erneut.',

    'upload' => [
        'choose' => 'Audiodatei wählen', 'choose_many' => 'Audiodateien wählen',
        'formats' => 'MP3, M4A, M4B, AAC oder Ogg Vorbis',
        'uploading' => 'Wird hochgeladen …', 'remove' => 'Entfernen', 'retry' => 'Erneut versuchen',
        'failed' => 'Upload fehlgeschlagen.',
        'too_large' => 'Die Datei ist zu gross (maximal :mb MB).',
        'invalid_type' => 'Diese Datei ist kein unterstütztes Audio (MP3, M4A, M4B, AAC oder Ogg Vorbis).',
        'missing_file' => 'Die Audiodatei wurde nicht gefunden. Bitte lade sie erneut hoch.',
    ],
];
