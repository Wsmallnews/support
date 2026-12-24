<?php

namespace Wsmallnews\Support\Filament\Widgets;

use Filament\Widgets\Widget;
use Wsmallnews\Support\Filament\Widgets\Concerns\ResolvesWidgetConfiguration;

/**
 * Base for Filament widgets that render inside a panel.
 *
 * The panel binds its site in `SiteContext`; module and partition information
 * come from the rendering page/resource through the widget configuration props.
 */
abstract class Base extends Widget
{
    use ResolvesWidgetConfiguration;

    /** Widgets embedded in a page/resource without a partition prop share the main partition. */
    public static function getDefaultPartition(): ?string
    {
        return 'main';
    }
}
