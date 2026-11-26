<div>
    <label for="f-{{ $name }}" class="admin-label">{{ $label }}</label>
    <select id="f-{{ $name }}" name="{{ $name }}" class="admin-input">
        @foreach ($options as $val => $text)
            <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $text }}</option>
        @endforeach
    </select>
</div>
