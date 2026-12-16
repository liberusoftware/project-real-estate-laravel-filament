<?php

declare(strict_types=1);

namespace Liberu\Foundation\AnalyticsCoreLivewire\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

final class TestDashboardWidget extends Model
{
    protected $table = 'dashboard_widgets';

    protected $guarded = [];
}
