<?php

declare(strict_types=1);

namespace Liberu\Foundation\AnalyticsCoreLivewire;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View as ViewFacade;
use Livewire\Component;

class Dashboard extends Component
{
    /** @var Collection<int, Model> */
    public Collection $widgets;

    public function __construct()
    {
        $this->widgets = new Collection();
    }

    public function mount(): void
    {
        $relation = $this->userWidgetsRelation();

        if ($relation === null) {
            $this->widgets = new Collection();

            return;
        }

        $this->widgets = $relation->orderBy('position')->get();
    }

    /**
     * @param  array<int, int|string>  $orderedIds
     */
    public function updateWidgetOrder(array $orderedIds): void
    {
        $relation = $this->userWidgetsRelation();

        if ($relation === null) {
            return;
        }

        foreach ($orderedIds as $position => $id) {
            $relation->getRelated()->newQuery()->where('id', $id)->update(['position' => $position + 1]);
        }
    }

    public function addWidget(string $type): void
    {
        $relation = $this->userWidgetsRelation();

        if ($relation === null) {
            return;
        }

        $position = $this->widgets->count() + 1;
        $widget = $relation->create([
            'widget_type' => $type,
            'position' => $position,
        ]);
        $this->widgets->push($widget);
    }

    public function removeWidget(int $widgetId): void
    {
        $relation = $this->userWidgetsRelation();

        if ($relation !== null) {
            $relation->getRelated()->newQuery()->whereKey($widgetId)->delete();
        }

        $this->widgets = $this->widgets
            ->reject(static fn (Model $widget): bool => $widget->getKey() == $widgetId)
            ->values();
    }

    public function render(): Factory|View
    {
        /** @var view-string $view */
        $view = 'livewire.dashboard';

        return ViewFacade::make($view);
    }

    /**
     * @return HasMany<Model, Model>|null
     */
    private function userWidgetsRelation(): ?HasMany
    {
        $user = auth()->user();

        if ($user === null || ! method_exists($user, 'dashboardWidgets')) {
            return null;
        }

        $relation = $user->dashboardWidgets();

        return $relation instanceof HasMany ? $relation : null;
    }
}
