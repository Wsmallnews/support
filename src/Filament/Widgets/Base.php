<?php

namespace Wsmallnews\Support\Filament\Widgets;

use Filament\Widgets\Widget;
use Wsmallnews\Support\Filament\Concerns\HasPartition;
use Wsmallnews\Support\Filament\Widgets\Concerns\ResolvesWidgetConfiguration;

/**
 * Base for Filament widgets that render inside a panel.
 *
 * A widget's data context (site, moduleId, partition) is passed explicitly by
 * the rendering page/resource. Its permission nodes always belong to the
 * widget's own module and the main partition.
 */
abstract class Base extends Widget
{
    use HasPartition;
    use ResolvesWidgetConfiguration;
}
