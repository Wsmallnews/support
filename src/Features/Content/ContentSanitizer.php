<?php

namespace Wsmallnews\Support\Features\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Allow-list based HTML sanitizer built on Symfony's HtmlSanitizer. Elements outside the list
 * are unwrapped to their text, dangerous containers are removed with their content, and URL
 * attributes limited to safe schemes. The result is HTML that is safe to print in a page body.
 */
final class ContentSanitizer
{
    /** Elements kept as-is; every other harmless element is unwrapped to its children. */
    private const ALLOWED_ELEMENTS = [
        'a' => ['href', 'target', 'title'],
        'abbr' => [],
        'b' => [],
        'blockquote' => [],
        'br' => [],
        'cite' => [],
        'code' => [],
        'dd' => [],
        'del' => [],
        'dl' => [],
        'dt' => [],
        'em' => [],
        'figcaption' => [],
        'figure' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'hr' => [],
        'i' => [],
        'img' => ['alt', 'height', 'src', 'width'],
        'ins' => [],
        'kbd' => [],
        'li' => [],
        'mark' => [],
        'ol' => ['start'],
        'p' => [],
        'pre' => [],
        'q' => [],
        's' => [],
        'small' => [],
        'span' => [],
        'strong' => [],
        'sub' => [],
        'sup' => [],
        'table' => [],
        'tbody' => [],
        'td' => ['colspan', 'rowspan'],
        'tfoot' => [],
        'th' => ['colspan', 'rowspan', 'scope'],
        'thead' => [],
        'tr' => [],
        'u' => [],
        'ul' => [],
    ];

    /** Dangerous elements removed together with their content. */
    private const DROPPED_ELEMENTS = [
        'applet', 'audio', 'base', 'button', 'canvas', 'embed', 'form', 'frame', 'frameset', 'head',
        'iframe', 'input', 'link', 'math', 'meta', 'noembed', 'noframes', 'noscript', 'object',
        'plaintext', 'script', 'select', 'style', 'svg', 'template', 'textarea', 'title', 'video', 'xmp',
    ];

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block);

        foreach (self::ALLOWED_ELEMENTS as $element => $attributes) {
            $config = $config->allowElement($element, [...$attributes, 'class']);
        }

        foreach (self::DROPPED_ELEMENTS as $element) {
            $config = $config->dropElement($element);
        }

        $config = $config
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(-1);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): string
    {
        return $this->sanitizer->sanitize((string) $html);
    }
}
