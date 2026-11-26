{{-- DELETE form with a browser confirm. <x-admin.delete-button :action="…" confirm="Delete X?" /> --}}
@props(['action', 'confirm' => 'Are you sure?', 'label' => 'Delete'])
<form method="POST" action="{{ $action }}" onsubmit="return confirm(@js($confirm))" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => 'admin-btn-danger']) }}>{{ $label }}</button>
</form>
