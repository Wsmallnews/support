<?php

namespace Wsmallnews\Support\Features\Content;

use Spatie\LaravelMarkdown\MarkdownBladeComponent;
use Wsmallnews\Support\Enums\ContentType;

/**
 * Turns stored content into HTML for display. Rich text and Markdown are sanitized by default;
 * plain text is escaped and keeps its line breaks; a caller that knows its content is trusted
 * may switch sanitization off explicitly.
 */
final class ContentRenderer
{
    public function __construct(protected ContentSanitizer $sanitizer) {}

    public function render(ContentType $contentType, mixed $content, bool $sanitize = true): string
    {
        return match ($contentType) {
            ContentType::Markdown => $this->markdown((string) $content, $sanitize),
            ContentType::Richtext => $this->richText((string) $content, $sanitize),
            ContentType::Images => '',
            default => $this->plainText((string) $content),
        };
    }

    public function richText(string $html, bool $sanitize = true): string
    {
        return $sanitize ? $this->sanitizer->sanitize($html) : $html;
    }

    public function markdown(string $markdown, bool $sanitize = true): string
    {
        if (blank($markdown)) {
            return '';
        }

        $html = (new MarkdownBladeComponent)->toHtml($markdown);

        return $sanitize ? $this->sanitizer->sanitize($html) : $html;
    }

    /** Plain text is never HTML: escape it, then keep the user's line breaks. */
    public function plainText(string $text): string
    {
        return nl2br(e($text), false);
    }
}
