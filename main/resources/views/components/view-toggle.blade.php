@props(['target', 'default' => 'grid', 'label' => 'Content layout'])
<div class="view-toggle" data-view-toggle="{{ $target }}" data-view-default="{{ $default }}" role="group" aria-label="{{ $label }}">
    <button type="button" data-view-option="grid" aria-pressed="{{ $default === 'grid' ? 'true' : 'false' }}" title="Grid view">Grid</button>
    <button type="button" data-view-option="list" aria-pressed="{{ $default === 'list' ? 'true' : 'false' }}" title="List view">List</button>
</div>
