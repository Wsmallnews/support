@props([
    'content' => null,                    // Content
    'contentType' => null,                // Content type: textarea, markdown or richtext
    'sanitize' => true,                   // Sanitize rich text and markdown (off only for trusted content)
    'maxHeight' => 350                    // Default content height
])

@php
    use Wsmallnews\Support\Enums\ContentType;

    $contentType ??= ContentType::Textarea;
@endphp

<div
    class="sn-collapse-container"
    x-data="{
        collapsed: false,
        needCollapse: false,
        init() {
            $nextTick(() => {
                const el = this.$refs.content;
                this.needCollapse = el.scrollHeight > {{ $maxHeight }};
                this.collapsed = this.needCollapse;
            });
        },
        toggle() {
            this.collapsed = !this.collapsed;
        }
    }"
>
    <div
        x-ref="container"
        x-cloak
        class="sn-collapse-content"
        :class="collapsed ? 'sn-collapsed' : 'sn-expanded'"
        :style="collapsed ? 'max-height: {{ $maxHeight }}px' : 'max-height: none'"
    >
        <div x-ref="content">
            <x-sn-support::content
                :content-type="$contentType"
                :content="$content"
                :sanitize="$sanitize"
            />
        </div>
        <div
            class="sn-collapse-fade"
            x-show="collapsed"
            x-transition.opacity.duration.100ms
        ></div>
    </div>
    <div
        x-show="needCollapse"
        x-cloak
        class="sn-collapse-toggle"
        @click="toggle()"
    >
        <span x-text="collapsed ? '{{ __('sn-support::support.expand_all') }}' : '{{ __('sn-support::support.collapse') }}'"></span>
        <x-filament::icon x-show="collapsed" icon="heroicon-m-chevron-down" class="size-4 font-semibold" />
        <x-filament::icon x-show="!collapsed" icon="heroicon-m-chevron-up" class="size-4 font-semibold" />
    </div>
</div>