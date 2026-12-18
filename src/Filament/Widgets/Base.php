<?php

namespace Wsmallnews\Support\Filament\Widgets;

use Filament\Widgets\Widget;
use Wsmallnews\Support\Filament\Widgets\Concerns\ResolvesWidgetModule;

/**
 * Base for Filament widgets that render inside a panel.
 *
 * The panel binds its site in `SiteContext`; only the owning module is passed
 * in, because a panel request has no frontend context.
 */
abstract class Base extends Widget
{
    use ResolvesWidgetModule;
}
