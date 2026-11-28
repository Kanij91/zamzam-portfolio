<div id="education" aria-labelledby="education-heading">
    <x-section-heading
        id="education-heading"
        eyebrow="Education"
        title="Academic Background"
    />

    <ol>
        @foreach($education as $entry)
            <x-timeline-item
                :title="$entry->qualification"
                :subtitle="filled($entry->institution) ? $entry->institution : null"
                :period="$entry->period_label"
                :is-last="$loop->last"
            />
        @endforeach
    </ol>
</div>
