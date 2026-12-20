<div>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" class="form-control">
        <option value="">Semua</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected(request($name) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</div>
