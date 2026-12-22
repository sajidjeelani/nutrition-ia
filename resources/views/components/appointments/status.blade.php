@props(['status'])
<x-ui.badge :variant="match($status) { 'confirmed', 'completed' => 'teal', 'to_confirm' => 'sand', 'cancelled', 'no_show' => 'coral', default => 'navy' }" dot>{{ __('appointments.statuses.'.$status) }}</x-ui.badge>
