<?php

use App\Enums\GameStatus;
use App\Models\GameRecord;
use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    // 12:00 on 26 Nov in Nairobi (UTC+3).
    $this->travelTo(CarbonImmutable::parse('2026-11-26 09:00:00', 'UTC'));
    $this->team = institution('Chart Bar');
    $this->director = director($this->team);
    $this->jane = attendant($this->team, User::factory()->create(['name' => 'Jane Attendant']));
});

function dashboard()
{
    return Livewire::actingAs(test()->director)->test('pages::director.dashboard', ['current_team' => test()->team->slug]);
}

function game_at(string $utc, array $attributes = []): GameRecord
{
    return GameRecord::factory()->create([
        'institution_id' => test()->team->id,
        'attendant_id' => test()->jane->id,
        'local_timestamp' => CarbonImmutable::parse($utc, 'UTC'),
        ...$attributes,
    ]);
}

test('the dashboard draws every chart from real data', function () {
    game_at('2026-11-26 06:00:00', ['payment_method' => 'Cash']);
    game_at('2026-11-25 06:00:00', ['payment_method' => 'M-Pesa']);
    game_at('2026-11-26 06:30:00', ['status' => GameStatus::Failed]);

    dashboard()
        ->assertOk()
        ->assertSee('Good afternoon')
        ->assertSee('Games, last 14 days')
        ->assertSee('Payment split')
        ->assertSee('Busiest hours')
        ->assertSee('Success rate')
        ->assertSee('Top attendants')
        ->assertSee('Jane Attendant')
        ->assertSeeHtml('<svg')
        // The 14-day chart has a hover label for each day, and today's games are in it.
        ->assertSeeHtml('title="Cash, 26 Nov: 1"')
        ->assertSeeHtml('title="M-Pesa, 25 Nov: 1"');
});

test('a brand new institution still shows a complete, readable dashboard', function () {
    dashboard()
        ->assertOk()
        ->assertSee('No games yet today')
        ->assertSee('No games in this period.')
        ->assertSee('No games in this time yet')
        ->assertSee('Nothing in this period.')
        ->assertDontSee('NaN')
        ->assertDontSee('Division by zero');
});

test('changes against yesterday are only shown when there is something to compare', function () {
    game_at('2026-11-26 06:00:00');
    dashboard()->assertDontSee('vs yesterday');

    game_at('2026-11-25 06:00:00');
    game_at('2026-11-25 06:10:00');
    dashboard()->assertSee('-50%')->assertSee('vs yesterday');
});

test('quick ranges set the dates and show which one is on', function () {
    dashboard()
        ->assertSet('from', '')
        ->call('preset', 'today')->assertSet('from', '2026-11-26')->assertSet('to', '2026-11-26')
        ->call('preset', 'week')->assertSet('from', '2026-11-20')
        ->call('preset', 'month')->assertSet('from', '2026-10-28')
        ->call('preset', 'this-month')->assertSet('from', '2026-11-01')
        ->call('preset', 'all')->assertSet('from', '')->assertSet('to', '');

    expect(dashboard()->call('preset', 'week')->instance()->activePreset())->toBe('week')
        ->and(dashboard()->set('from', '2026-11-03')->instance()->activePreset())->toBe('');
});

test('the period charts follow the chosen range', function () {
    game_at('2026-11-26 06:00:00', ['payment_method' => 'Cash']);
    game_at('2026-11-10 06:00:00', ['payment_method' => 'M-Pesa']);

    $page = dashboard();
    expect($page->instance()->periodTotals()['games'])->toBe(2);

    $page->call('preset', 'today');
    expect($page->instance()->periodTotals())->toMatchArray(['games' => 1, 'cash' => 1, 'mpesa' => 0])
        ->and(array_sum($page->instance()->hours()['games']))->toBe(1);
});

test('the calendar browses months, never into the future, and links days to their games', function () {
    game_at('2026-11-26 06:00:00');
    game_at('2026-10-15 06:00:00');

    $page = dashboard()->assertSee('November 2026')->assertSeeHtml('from=2026-11-26&amp;to=2026-11-26');

    $page->call('nextMonth')->assertSee('November 2026');
    $page->call('previousMonth')->assertSee('October 2026');
    expect($page->instance()->calendar())->toBe(['2026-10-15' => 1]);

    $page->set('month', 'not-a-month')->assertSee('November 2026');
    $page->set('month', '2031-01')->assertSee('November 2026');
});

test('days the calendar links to open that day on the games page', function () {
    game_at('2026-11-26 06:00:00', ['code' => 'DAY226']);
    game_at('2026-11-25 06:00:00', ['code' => 'DAY225']);

    Livewire::actingAs($this->director)
        ->withQueryParams(['from' => '2026-11-26', 'to' => '2026-11-26'])
        ->test('pages::director.games', ['current_team' => $this->team->slug])
        ->assertSee('DAY226')
        ->assertDontSee('DAY225');
});

test('attendant cards show today\'s games and when each last played', function () {
    $omar = attendant($this->team, User::factory()->create(['name' => 'Omar Attendant']));
    game_at('2026-11-26 06:00:00');
    game_at('2026-11-26 06:10:00');
    game_at('2026-11-20 06:00:00', ['attendant_id' => $omar->id]);

    $page = Livewire::actingAs($this->director)->test('pages::director.attendants', ['current_team' => $this->team->slug]);

    $page->assertSee('Jane Attendant')->assertSee('Omar Attendant')->assertSee('20 Nov 2026, 09:00');
    expect($page->instance()->activity()[$this->jane->id]['today'])->toBe(2)
        ->and($page->instance()->activity()[$omar->id]['today'])->toBe(0);
});

test('shift and game pages show totals for everything the filters match, not one page', function () {
    GameRecord::factory()->count(30)->create(['institution_id' => $this->team->id, 'attendant_id' => $this->jane->id, 'local_timestamp' => now()]);
    Shift::factory()->create(['institution_id' => $this->team->id, 'attendant_id' => $this->jane->id, 'total_cash' => 7, 'total_mpesa' => 3]);
    Shift::factory()->create(['institution_id' => $this->team->id, 'attendant_id' => $this->jane->id, 'start_time' => now()->subDay(), 'end_time' => now()->subDay()->addHours(6), 'total_cash' => 5, 'total_mpesa' => 1]);

    expect(Livewire::actingAs($this->director)->test('pages::director.games', ['current_team' => $this->team->slug])->instance()->totals()['games'])->toBe(30);

    $shifts = Livewire::actingAs($this->director)->test('pages::director.shifts', ['current_team' => $this->team->slug]);
    expect($shifts->instance()->totals())->toBe(['shifts' => 2, 'cash' => 12, 'mpesa' => 4]);
});

test('the system overview and institution pages draw their charts', function () {
    game_at('2026-11-26 06:00:00', ['payment_method' => 'Cash']);
    $admin = User::factory()->systemAdmin()->create();

    Livewire::actingAs($admin)->test('pages::admin.overview')
        ->assertSee('Games, last 14 days')
        ->assertSee('Busiest institutions')
        ->assertSee('Chart Bar')
        ->assertSee('Sync health')
        ->assertSeeHtml('<svg');

    Livewire::actingAs($admin)->test('pages::admin.institution', ['institutionId' => $this->team->id])
        ->assertSee('Chart Bar')
        ->assertSee('Payment split')
        ->assertSee('Jane Attendant');

    Livewire::actingAs($admin)->test('pages::admin.institutions')->assertSee('Chart Bar')->assertSee('New institution');
});

test('every page uses the brand layout in light and dark mode, with the logo', function () {
    $this->actingAs($this->director)->get(route('dashboard', ['current_team' => $this->team->slug]))
        ->assertOk()
        ->assertSee('logo.svg', false)
        ->assertSee('flux.appearance', false)
        ->assertSee('brand-panel', false);

    auth()->logout();
    $this->get(route('login'))->assertOk()->assertSee('Every table.')->assertSee('logo.svg', false);
});
