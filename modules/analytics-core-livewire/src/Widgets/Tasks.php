<?php

declare(strict_types=1);

namespace Liberu\Foundation\AnalyticsCoreLivewire\Widgets;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View as ViewFacade;
use Livewire\Component;

class Tasks extends Component
{
    public Model $widget;

    public function render(): Factory|View
    {
        /** @var view-string $view */
        $view = 'livewire.widgets.tasks';

        return ViewFacade::make($view);
    }
}
