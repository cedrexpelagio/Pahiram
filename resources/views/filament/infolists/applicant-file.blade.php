@php
    $record = $getRecord();
    $path = match ($type) {
        'id' => $record->valid_id_path,
        'photo' => $record->profile_photo_path,
        'selfie' => $record->id_selfie_path,
    };
    $url = $path ? route('applicant.file', [$record, $type]) : null;
    $isPdf = $path && str_ends_with(strtolower($path), '.pdf');
@endphp

<div>
    <p style="font-weight: 600; margin-bottom: 0.5rem">{{ $title }}</p>

    @if (! $url)
        <p>Not provided</p>
    @elseif ($isPdf)
        <iframe src="{{ $url }}" title="{{ $title }}" style="width: 100%; height: 32rem"></iframe>
    @else
        <img src="{{ $url }}" alt="{{ $title }}"
             style="width: 100%; max-height: 32rem; object-fit: contain">
    @endif

    @if ($url)
        <a href="{{ $url }}" target="_blank" rel="noopener"><u>Open full size</u></a>
    @endif
</div>
