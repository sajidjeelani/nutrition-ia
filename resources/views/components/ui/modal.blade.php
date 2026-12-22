@props(['id', 'title', 'size' => ''])
<div {{ $attributes->class(['modal', 'fade'])->merge(['id' => $id, 'tabindex' => '-1', 'aria-labelledby' => $id.'-title', 'aria-hidden' => 'true']) }}>
    <div class="modal-dialog {{ $size ? 'modal-'.$size : '' }} modal-dialog-centered"><div class="modal-content ui-modal">
        <div class="modal-header"><h2 class="modal-title fs-5" id="{{ $id }}-title">{{ $title }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ui.dismiss') }}"></button></div>
        <div class="modal-body">{{ $slot }}</div>
        <div class="modal-footer">{{ $actions ?? '' }}</div>
    </div></div>
</div>
