@props(['seconds'])
@php($minutes = (int) round($seconds / 60))
{{ $minutes >= 60 ? __('app.hours', ['h' => intdiv($minutes, 60), 'm' => $minutes % 60]) : __('app.minutes', ['m' => max(1, $minutes)]) }}
