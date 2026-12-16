<?php

declare(strict_types=1);

namespace Liberu\Foundation\AnalyticsCoreLivewire;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View as ViewFacade;
use Livewire\Component;

class ReportCustomizer extends Component
{
    public string $reportType = 'contact-interactions';

    public string $dateRange = 'last-30-days';

    /** @var array<string, mixed> */
    public array $filters = [];

    private ?object $reportingService = null;

    public function boot(?object $reportingService = null): void
    {
        if ($reportingService !== null) {
            $this->reportingService = $reportingService;

            return;
        }

        $reportingServiceClass = 'Liberu\\CRM\\SalesWorkspace\\Services\\ReportingService';

        if ($this->reportingService === null && (app()->bound($reportingServiceClass) || class_exists($reportingServiceClass))) {
            $resolved = app($reportingServiceClass);

            if (is_object($resolved)) {
                $this->reportingService = $resolved;
            }
        }
    }

    public function updatedReportType(): void
    {
        $this->filters = [];
    }

    public function updatedDateRange(): void
    {
        $this->filters['date_range'] = $this->dateRange;
    }

    /**
     * @return array<string, mixed>
     */
    public function generateReport(): array
    {
        return match ($this->reportType) {
            'contact-interactions' => $this->buildContactInteractionsReport(),
            'sales-pipeline' => $this->buildSalesPipelineReport(),
            'customer-engagement' => $this->buildCustomerEngagementReport(),
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContactInteractionsReport(): array
    {
        $raw = $this->fetchReportData('getContactInteractionsData');

        return [
            'type' => 'pie',
            'data' => [
                'labels' => $raw->pluck('name'),
                'datasets' => [['label' => 'Activities count', 'data' => $raw->pluck('activities_count')]],
            ],
            'raw' => $raw,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSalesPipelineReport(): array
    {
        $raw = $this->fetchReportData('getSalesPipelineData');

        return [
            'type' => 'bar',
            'data' => [
                'labels' => $raw->pluck('stage'),
                'datasets' => [['label' => 'Total value', 'data' => $raw->pluck('total_value')]],
            ],
            'raw' => $raw,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCustomerEngagementReport(): array
    {
        $raw = $this->fetchReportData('getCustomerEngagementData');

        return [
            'type' => 'line',
            'data' => [
                'labels' => $raw->pluck('date'),
                'datasets' => [['label' => 'Count', 'data' => $raw->pluck('count')]],
            ],
            'raw' => $raw,
        ];
    }

    /**
     * @return Collection<int, mixed>
     */
    private function fetchReportData(string $method): Collection
    {
        if ($this->reportingService === null || ! is_callable([$this->reportingService, $method])) {
            return new Collection();
        }

        $raw = $this->reportingService->{$method}($this->filters);

        return $raw instanceof Collection ? $raw : new Collection();
    }

    public function render(): Factory|View
    {
        $data = $this->generateReport();

        /** @var view-string $view */
        $view = 'livewire.report-customizer';

        return ViewFacade::make($view, ['data' => $data], []);
    }
}
