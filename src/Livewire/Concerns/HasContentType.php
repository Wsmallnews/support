<?php

namespace Wsmallnews\Support\Livewire\Concerns;

use Wsmallnews\Support\Enums\ContentType;

/**
 * Content type of a component's editor: input state the client may change at runtime, never locked and
 * never the type of stored rows. Null follows the component default.
 */
trait HasContentType
{
    /** Content type of the editor; null follows the component default. */
    public ?ContentType $contentType = null;

    /** Whether the content type is a rich editor. */
    public function isFormattedContent(): bool
    {
        return in_array($this->getContentType(), [ContentType::Richtext, ContentType::Markdown], true);
    }

    /** Effective content type: the value set on the component, else the default. */
    public function getContentType(): ContentType
    {
        return $this->contentType ?? $this->defaultContentType();
    }

    /** Default used when no content type was set; override to follow a package config. */
    protected function defaultContentType(): ContentType
    {
        return ContentType::Textarea;
    }
}
