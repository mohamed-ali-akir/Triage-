<?php

use App\Models\Ticket;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Demo\DemoMode;

// The reset rebuilds the whole database (migrate:fresh): it cannot run inside the transaction
// of a Feature test, hence here, with tables that are really migrated.

test('the nightly reset of the demo erases what was added and rebuilds the fictional data', function () {
    config(['demo.enabled' => true]);
    DemoMode::lockDown();
    app()->forgetInstance(AiProvider::class);

    User::factory()->create(['email' => 'intrus@exemple.test']);

    $this->artisan('triage:demo-reset')
        ->expectsOutputToContain('Démo remise à zéro')
        ->assertSuccessful();

    expect(User::query()->where('email', 'intrus@exemple.test')->exists())->toBeFalse()
        ->and(User::count())->toBe(8)
        ->and(Ticket::count())->toBe(15);

    foreach (config('demo.accounts') as $email) {
        expect(User::query()->where('email', $email)->where('is_active', true)->exists())->toBeTrue();
    }
});
