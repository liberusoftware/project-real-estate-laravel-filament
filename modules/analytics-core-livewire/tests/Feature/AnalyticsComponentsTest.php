<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Liberu\Foundation\AnalyticsCoreLivewire\Dashboard;
use Liberu\Foundation\AnalyticsCoreLivewire\ReportCustomizer;
use Liberu\Foundation\AnalyticsCoreLivewire\Tests\Fixtures\TestDashboardWidget;
use Liberu\Foundation\AnalyticsCoreLivewire\Tests\Fixtures\TestUser;
use Liberu\Foundation\AnalyticsCoreLivewire\Widgets\Stats;
use Liberu\Foundation\AnalyticsCoreLivewire\Widgets\Tasks;

beforeEach(function (): void {
    View::addLocation(__DIR__.'/../Fixtures/views');

    Schema::dropIfExists('dashboard_widgets');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('dashboard_widgets', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->string('widget_type');
        $table->unsignedInteger('position')->default(1);
        $table->json('settings')->nullable();
        $table->timestamps();
    });
});

it('handles dashboard lifecycle safely when unauthenticated', function (): void {
    $dashboard = new Dashboard();
    $dashboard->mount();
    $dashboard->updateWidgetOrder([1, 2]);
    $dashboard->addWidget('stats');
    $dashboard->removeWidget(1);

    expect($dashboard->widgets)->toBeInstanceOf(Collection::class)
        ->and($dashboard->widgets)->toBeEmpty()
        ->and($dashboard->render()->name())->toBe('livewire.dashboard');
});

it('loads, reorders, adds, and removes dashboard widgets for an authenticated user', function (): void {
    $user = TestUser::query()->create([
        'name' => 'Ada',
        'email' => 'ada@example.test',
        'password' => 'secret',
    ]);

    $this->actingAs($user);

    $first = TestDashboardWidget::query()->create([
        'user_id' => $user->id,
        'widget_type' => 'stats',
        'position' => 2,
    ]);
    $second = TestDashboardWidget::query()->create([
        'user_id' => $user->id,
        'widget_type' => 'tasks',
        'position' => 1,
    ]);

    $dashboard = new Dashboard();
    $dashboard->mount();

    expect($dashboard->widgets->pluck('id')->all())->toBe([$second->id, $first->id]);

    $dashboard->updateWidgetOrder([$first->id, $second->id]);

    expect($first->fresh()->position)->toBe(1)
        ->and($second->fresh()->position)->toBe(2);

    $dashboard->addWidget('stats');

    expect($dashboard->widgets)->toHaveCount(3);

    $created = $dashboard->widgets->last();

    expect($created)->not->toBeNull()
        ->and($created->position)->toBe(3);

    $dashboard->removeWidget((int) $second->id);

    expect($dashboard->widgets->pluck('id')->all())->toBe([$first->id, $created->id])
        ->and(TestDashboardWidget::query()->find($second->id))->toBeNull();
});

it('builds reports, handles filter hooks, and resolves bound reporting services', function (): void {
    $rows = collect([
        (object) [
            'name' => 'Ada',
            'activities_count' => 3,
            'stage' => 'qualified',
            'total_value' => 120,
            'date' => '2026-01-01',
            'count' => 4,
        ],
    ]);

    $service = new class($rows)
    {
        public function __construct(private readonly Collection $rows) {}

        public function getContactInteractionsData(array $filters): Collection
        {
            return $this->rows;
        }

        public function getSalesPipelineData(array $filters): Collection
        {
            return $this->rows;
        }

        public function getCustomerEngagementData(array $filters): Collection
        {
            return $this->rows;
        }
    };

    $component = new ReportCustomizer();
    $component->boot($service);

    $component->reportType = 'contact-interactions';
    $contacts = $component->generateReport();
    expect($contacts['type'])->toBe('pie')
        ->and($contacts['data']['labels']->all())->toBe(['Ada'])
        ->and($contacts['data']['datasets'][0]['data']->all())->toBe([3]);

    $component->reportType = 'sales-pipeline';
    $pipeline = $component->generateReport();
    expect($pipeline['type'])->toBe('bar')
        ->and($pipeline['data']['labels']->all())->toBe(['qualified'])
        ->and($pipeline['data']['datasets'][0]['data']->all())->toBe([120]);

    $component->reportType = 'customer-engagement';
    $engagement = $component->generateReport();
    expect($engagement['type'])->toBe('line')
        ->and($engagement['data']['labels']->all())->toBe(['2026-01-01'])
        ->and($engagement['data']['datasets'][0]['data']->all())->toBe([4]);

    $component->reportType = 'unsupported';
    expect($component->generateReport())->toBe([])
        ->and($component->render()->name())->toBe('livewire.report-customizer');

    $component->filters = ['foo' => 'bar'];
    $component->updatedReportType();
    expect($component->filters)->toBe([]);

    $component->dateRange = 'last-90-days';
    $component->updatedDateRange();
    expect($component->filters)->toBe(['date_range' => 'last-90-days']);

    $unconfigured = new ReportCustomizer();
    $unconfigured->boot();
    expect($unconfigured->generateReport()['raw']->all())->toBe([]);

    app()->instance('Liberu\\CRM\\SalesWorkspace\\Services\\ReportingService', $service);
    $resolved = new ReportCustomizer();
    $resolved->boot();
    expect($resolved->generateReport()['data']['labels']->all())->toBe(['Ada']);
});

it('renders the stats and tasks widget components', function (): void {
    $widget = new TestDashboardWidget(['widget_type' => 'stats', 'position' => 1]);

    $stats = new Stats();
    $stats->widget = $widget;

    $tasks = new Tasks();
    $tasks->widget = $widget;

    expect($stats->render()->name())->toBe('livewire.widgets.stats')
        ->and($tasks->render()->name())->toBe('livewire.widgets.tasks');
});
