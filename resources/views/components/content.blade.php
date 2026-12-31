@props([
    'content' => null,
    'contentType' => null,
    'sanitize' => true,
])

@php
    use Wsmallnews\Support\Enums\ContentType;
    use Wsmallnews\Support\Features\Content\ContentRenderer;

    $contentType ??= ContentType::Textarea;

    // Image content is a JSON array of media values (legacy bare paths are normalised too).
    if ($contentType == ContentType::Images) {
        $decoded = is_array($content) ? $content : json_decode((string) ($content ?? ''), true);
        $images = collect(is_array($decoded) ? $decoded : [])
            ->map(fn ($item) => is_string($item) && filled($item) ? ['path' => $item] : $item)
            ->filter(fn ($item) => is_array($item) && filled($item['path'] ?? null))
            ->values()
            ->all();

        $content = media_urls($images);
    }

    $renderedContent = $contentType == ContentType::Images
        ? null
        : app(ContentRenderer::class)->render($contentType, $content, $sanitize);
@endphp

<div class="sn-content-container">
    @if ($contentType == ContentType::Images)
        {{-- Long-form image stack: full width, no gaps --}}
        @if (count($content))
            <div class="sn-content-images w-full">
                @foreach ($content as $url)
                    <img
                        src="{{ $url }}"
                        class="block w-full"
                        loading="lazy"
                        alt=""
                    />
                @endforeach
            </div>
        @endif
    @elseif ($contentType == ContentType::Markdown || $contentType == ContentType::Richtext)
        <div class="fi-prose sn-prose">
            {!! $renderedContent !!}
        </div>
    @else
        <div class="sn-content-text">
            {!! $renderedContent !!}
        </div>
    @endif
</div>
