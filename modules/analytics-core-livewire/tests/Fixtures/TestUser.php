<?php

declare(strict_types=1);

namespace Liberu\Foundation\AnalyticsCoreLivewire\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User;

final class TestUser extends User
{
    protected $table = 'users';

    protected $guarded = [];

    /**
     * @return HasMany<TestDashboardWidget, $this>
     */
    public function dashboardWidgets(): HasMany
    {
        return $this->hasMany(TestDashboardWidget::class, 'user_id');
    }
}
