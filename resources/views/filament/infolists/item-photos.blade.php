@php
    $record = $getRecord();
@endphp

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem">
    @foreach (array_values($record->photos ?? []) as $index => $path)
        <a href="{{ route('item.photo', [$record, $index]) }}" target="_blank" rel="noopener">
            <img src="{{ route('item.photo', [$record, $index]) }}"
                 alt="Photo {{ $index + 1 }} of {{ $record->name }}"
                 style="width: 100%; height: 14rem; object-fit: contain">
        </a>
    @endforeach
</div>
