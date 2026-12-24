@props([
    'pagination',
    'pageType' => null,
])

@php
    $pageType ??= $pagination->pageType;
    $pageName = $pagination->pageName;
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    {{-- Default slot = the rows; the host renders them from $pagination->items. --}}
    {{-- Named slots: `empty` renders when the page has no row (put <x-sn-support::empty> in it); `controls` replaces the pagination controls. --}}
    {{ $slot }}

    @if ($pagination->isEmpty())
        {{ $empty ?? '' }}
    @elseif (isset($controls))
        {{ $controls }}
    @else
        <div class="w-full mx-auto p-4">
            @if ($pageType === 'scroll')
                @if ($pagination->hasMore)
                    {{-- Keyed by page: a list shorter than the viewport gets a fresh sentinel, which is observed again and keeps loading. --}}
                    <div
                        class="sn-descript-text flex justify-center items-center gap-2"
                        wire:key="sn-pagination-{{ $pageName }}-{{ $pagination->page }}"
                        wire:intersect="$wire.nextPage('{{ $pageName }}')"
                    >
                        <x-filament::loading-indicator class="size-5" /> {{ __('sn-support::support.loading_more') }}
                    </div>
                @else
                    <div class="sn-descript-text flex justify-center items-center">
                        {{ __('sn-support::support.reached_bottom') }}
                    </div>
                @endif
            @elseif ($pageType === 'manual')
                <div class="sn-tip-text relative flex items-center gap-2">
                    <div class="w-8 inline-block">
                        <div class="h-0.25 w-8 border-b border-gray-400 absolute top-1/2"></div>
                    </div>

                    @if ($pagination->hasMore)
                        <div class="flex justify-center items-center gap-2" wire:loading.flex wire:target="nextPage('{{ $pageName }}')">
                            <x-filament::loading-indicator class="size-4 inline-block" /> {{ __('sn-support::support.loading_more') }}
                        </div>
                        <div wire:loading.remove wire:target="nextPage('{{ $pageName }}')">
                            <span class="cursor-pointer" wire:click="nextPage('{{ $pageName }}')">{{ __('sn-support::support.load_more') }}</span>
                        </div>
                    @else
                        <span>{{ __('sn-support::support.reached_bottom') }}</span>
                    @endif

                    <span class="cursor-pointer" @click="$dispatch('hidden')">{{ __('sn-support::support.collapse') }}</span>
                </div>
            @elseif ($pageType === 'paginator')
                {{ $pagination->links() }}
            @endif
        </div>
    @endif
</div>
