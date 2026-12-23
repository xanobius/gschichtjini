<?php

return [
    'calendar' => 'Advent calendar', 'calendars' => 'Advent calendars',
    'audiobook' => 'Audiobook', 'audiobooks' => 'Audiobooks',
    'user' => 'User', 'users' => 'Users',
    'door' => 'Door', 'doors' => 'Doors',
    'chapter' => 'Chapter', 'chapters' => 'Chapters',

    'title' => 'Title', 'published' => 'Published', 'updated_at' => 'Updated', 'duration' => 'Duration', 'audio' => 'Audio',

    'general' => 'General',
    'subdomain' => 'Subdomain',
    'subdomain_help' => 'Lowercase letters, digits and hyphens. The subdomain must also be set up at your host.',
    'subdomain_invalid' => 'Only lowercase letters, digits and hyphens (not at the start or end).',
    'subdomain_reserved' => 'This subdomain is reserved.',
    'subdomain_taken' => 'There is already a calendar for this subdomain in this year.',
    'year' => 'Year',
    'year_help' => 'Doors open in December of this year. A subdomain shows the published calendar with the highest year.',
    'design' => 'Design',
    'theme' => 'Theme',
    'theme_help' => 'Switching resets colours, font and door style to the defaults of the theme.',
    'background_image' => 'Background image',
    'color_background' => 'Background', 'color_door' => 'Doors', 'color_accent' => 'Accent', 'color_text' => 'Text',
    'font' => 'Font', 'door_style' => 'Door style', 'shuffle' => 'Shuffle doors', 'intro' => 'Intro text',
    'themes' => ['classic' => 'Classic', 'winter-night' => 'Winter night', 'minimal' => 'Minimal'],
    'door_styles' => ['solid' => 'Solid', 'framed' => 'Framed', 'glass' => 'Glass'],
    'preview' => 'Preview', 'open_public' => 'Open', 'duplicate' => 'Duplicate', 'duplicated' => 'Calendar duplicated',
    'filled_doors' => 'Filled doors',

    'from_book' => 'Take audio from an audiobook (optional)',
    'fill_from_book' => 'Fill from audiobook',
    'fill_from_book_help' => 'The first 24 chapters go behind doors 1 to 24 in order, with title and audio.',
    'doors_filled' => ':count of :total doors filled',

    'day' => 'Day', 'text' => 'Text', 'image' => 'Image', 'opens_at' => 'Opens on', 'content' => 'Content',

    'author' => 'Author', 'narrator' => 'Narrator', 'description' => 'Description', 'cover' => 'Cover', 'slug' => 'URL name',
    'access' => 'Access', 'access_help' => 'Only these users see the audiobook. Admins always see all of them.',
    'bulk_upload' => 'Upload several chapters',
    'bulk_upload_help' => 'Each file becomes a chapter, ordered by file name.',
    'chapters_created' => ':count chapters created',

    'name' => 'Name', 'email' => 'Email', 'is_admin' => 'Admin',
    'is_admin_help' => 'Full access to this admin area and all audiobooks.',
    'user_books' => 'Accessible audiobooks',
    'status' => 'Status', 'status_active' => 'Active', 'status_invited' => 'Invited', 'status_none' => 'Not invited',
    'invite' => 'Send invitation', 'invite_again' => 'Invite again',
    'invite_sent' => 'Invitation sent to :email',
    'invite_failed' => 'The invitation could not be sent',
    'invite_failed_body' => 'The user is saved. Check the mail settings and send the invitation again.',

    'upload' => [
        'choose' => 'Choose audio file', 'choose_many' => 'Choose audio files',
        'formats' => 'MP3, M4A, M4B, AAC or Ogg Vorbis',
        'uploading' => 'Uploading …', 'remove' => 'Remove', 'retry' => 'Try again',
        'failed' => 'Upload failed.',
        'too_large' => 'The file is too large (maximum :mb MB).',
        'invalid_type' => 'This file is not supported audio (MP3, M4A, M4B, AAC or Ogg Vorbis).',
        'missing_file' => 'The audio file was not found. Please upload it again.',
    ],
];
