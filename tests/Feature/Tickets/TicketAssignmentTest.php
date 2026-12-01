<?php

use App\Enums\TicketEventType;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidTicketTransition;
use App\Exceptions\TicketNotAssignable;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use App\Services\Tickets\TicketWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->technician = User::factory()->technician()->create();
});

test('a technician takes a triaged ticket', function () {
    $ticket = Ticket::factory()->triaged()->create();

    $this->actingAs($this->technician)
        ->patch("/tickets/{$ticket->id}/assign")
        ->assertRedirect("/tickets/{$ticket->id}")
        ->assertSessionHas('success');

    $ticket->refresh();

    expect($ticket->assignee_id)->toBe($this->technician->id)
        ->and($ticket->status)->toBe(TicketStatus::Assigned)
        ->and($ticket->taken_at)->not->toBeNull()
        ->and($ticket->events->pluck('type')->all())
        ->toBe([TicketEventType::Assigned, TicketEventType::StatusChanged]);
});

test('a ticket must be triaged before it is taken', function () {
    $ticket = Ticket::factory()->pendingValidation()->create();

    $this->actingAs($this->technician)
        ->from("/tickets/{$ticket->id}")
        ->patch("/tickets/{$ticket->id}/assign")
        ->assertRedirect("/tickets/{$ticket->id}")
        ->assertSessionHas('error');

    expect($ticket->refresh()->assignee_id)->toBeNull()
        ->and($ticket->status)->toBe(TicketStatus::PendingValidation)
        ->and($ticket->events()->count())->toBe(0);
});

test('another technician can take over a ticket without changing its status', function () {
    $ticket = Ticket::factory()->assignedTo($this->technician, TicketStatus::InProgress)->create();
    $colleague = User::factory()->technician()->create();

    $this->actingAs($colleague)->patch("/tickets/{$ticket->id}/assign")->assertRedirect();

    $event = $ticket->events()->sole();

    expect($ticket->refresh()->assignee_id)->toBe($colleague->id)
        ->and($ticket->status)->toBe(TicketStatus::InProgress)
        ->and($event->old_value)->toBe((string) $this->technician->id)
        ->and($event->new_value)->toBe((string) $colleague->id);
});

test('two technicians cannot take the same ticket at the same moment', function () {
    $ticket = Ticket::factory()->triaged()->create();
    $colleague = User::factory()->technician()->create();
    $workflow = app(TicketWorkflow::class);

    // Both pages were opened while the ticket was free: each request holds its own copy of it.
    $seenByColleague = Ticket::query()->findOrFail($ticket->id);

    $workflow->assign($ticket, $this->technician);

    expect(fn () => $workflow->assign($seenByColleague, $colleague))->toThrow(TicketNotAssignable::class);

    expect($ticket->refresh()->assignee_id)->toBe($this->technician->id)
        ->and($ticket->events()->where('type', TicketEventType::Assigned)->count())->toBe(1);
});

test('a status change is judged on the status in the database, not on an old copy', function () {
    $ticket = Ticket::factory()->assignedTo($this->technician, TicketStatus::InProgress)->create();
    $workflow = app(TicketWorkflow::class);

    // The same ticket, read by a second request before the first one resolved it.
    $oldCopy = Ticket::query()->findOrFail($ticket->id);

    $workflow->transition($ticket, TicketStatus::Resolved, $this->technician);

    // "In progress" to "waiting for the user" is allowed; "resolved" to "waiting" is not.
    expect(fn () => $workflow->transition($oldCopy, TicketStatus::WaitingUser, $this->technician))
        ->toThrow(InvalidTicketTransition::class);

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved);
});

test('a technician cannot take a ticket they already have', function () {
    $ticket = Ticket::factory()->assignedTo($this->technician)->create();

    $this->actingAs($this->technician)->patch("/tickets/{$ticket->id}/assign")->assertForbidden();
});

test('only technicians take tickets', function (string $state) {
    $ticket = Ticket::factory()->triaged()->create();
    $user = $state === 'requester' ? $ticket->requester : User::factory()->{$state}()->create();

    $this->actingAs($user)->patch("/tickets/{$ticket->id}/assign")->assertForbidden();

    expect($ticket->refresh()->assignee_id)->toBeNull();
})->with(['requester', 'admin']);

test('someone who may not give a ticket gets a 403, not the validation errors that list the technicians', function () {
    $ticket = Ticket::factory()->triaged()->create();

    $this->actingAs($ticket->requester)
        ->patch("/tickets/{$ticket->id}/assign", ['assignee_id' => 999999])
        ->assertForbidden();
});

test('a resolved or closed ticket cannot change hands', function (TicketStatus $status) {
    $ticket = Ticket::factory()->assignedTo($this->technician, $status)->create();
    $colleague = User::factory()->technician()->create();

    expect(fn () => app(TicketWorkflow::class)->assign($ticket, $colleague))
        ->toThrow(TicketNotAssignable::class);

    expect($ticket->refresh()->assignee_id)->toBe($this->technician->id);
})->with([TicketStatus::Resolved, TicketStatus::Closed]);

test('the whole life of a ticket, from creation to closure', function () {
    $requester = User::factory()->create();
    $category = Category::factory()->create();

    $this->actingAs($requester)->post('/tickets', [
        'title' => 'Plus de son sur mon poste',
        'description' => 'Depuis la mise à jour, le casque n\'est plus détecté.',
    ]);

    $ticket = Ticket::query()->sole();

    $this->actingAs($this->technician);
    $this->patch("/tickets/{$ticket->id}/triage", ['category_id' => $category->id, 'priority' => 'normal']);
    $this->patch("/tickets/{$ticket->id}/assign");
    $this->patch("/tickets/{$ticket->id}/status", ['status' => 'in_progress']);
    $this->patch("/tickets/{$ticket->id}/status", ['status' => 'resolved']);

    $this->actingAs($requester)->patch("/tickets/{$ticket->id}/status", ['status' => 'closed']);

    $ticket->refresh();

    expect($ticket->status)->toBe(TicketStatus::Closed)
        ->and($ticket->taken_at)->not->toBeNull()
        ->and($ticket->resolved_at)->not->toBeNull()
        ->and($ticket->closed_at)->not->toBeNull()
        // created, pending, category, priority, assigned, 4 status changes
        ->and($ticket->events()->count())->toBe(9);

    $this->actingAs($requester)
        ->get("/tickets/{$ticket->id}")
        ->assertOk()
        ->assertSee('Historique')
        ->assertSee($this->technician->name);
});

test('the history names every technician and category without one query per line', function () {
    $requester = User::factory()->create();
    $ticket = Ticket::factory()->triaged()->create(['requester_id' => $requester->id]);

    $queriesFor = function () use ($requester, $ticket): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($requester)->get("/tickets/{$ticket->id}")->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $before = $queriesFor();

    // Twelve more lines: six reassignments and six category changes, each naming two records.
    $technicians = User::factory()->technician()->count(7)->create();
    $categories = Category::factory()->count(7)->create();
    foreach (range(1, 6) as $i) {
        $ticket->events()->create(['type' => TicketEventType::Assigned, 'old_value' => $technicians[$i - 1]->id, 'new_value' => $technicians[$i]->id]);
        $ticket->events()->create(['type' => TicketEventType::CategoryChanged, 'old_value' => $categories[$i - 1]->id, 'new_value' => $categories[$i]->id]);
    }
    $categories[0]->delete();

    $response = $this->actingAs($requester)->get("/tickets/{$ticket->id}");
    $response->assertSee($technicians[6]->name)->assertSee($categories[6]->name)->assertSee('Catégorie supprimée');

    // At most the two queries that read all the names, whatever the length of the history.
    expect($queriesFor())->toBeLessThanOrEqual($before + 2);
});

test('a member of the support staff gives a ticket to a chosen technician, who is told', function (string $state) {
    Notification::fake();
    $dispatcher = User::factory()->{$state}()->create();
    $colleague = User::factory()->technician()->create(['name' => 'Camille Roux']);
    $ticket = Ticket::factory()->triaged()->create();

    $this->actingAs($dispatcher)->get("/tickets/{$ticket->id}")->assertOk()->assertSee('Assigner à…')->assertSee('Camille Roux');

    $this->actingAs($dispatcher)
        ->patch("/tickets/{$ticket->id}/assign", ['assignee_id' => $colleague->id])
        ->assertRedirect("/tickets/{$ticket->id}")
        ->assertSessionHas('success');

    expect($ticket->refresh()->assignee_id)->toBe($colleague->id)
        ->and($ticket->status)->toBe(TicketStatus::Assigned);

    // The history says who decided, not only who received the ticket.
    expect($ticket->events()->pluck('user_id')->unique()->all())->toBe([$dispatcher->id]);

    Notification::assertSentTo($colleague, TicketAssignedNotification::class);
})->with(['admin', 'technician']);

test('taking a ticket for oneself notifies nobody about the assignment', function () {
    Notification::fake();
    $ticket = Ticket::factory()->triaged()->create();

    $this->actingAs($this->technician)->patch("/tickets/{$ticket->id}/assign");

    Notification::assertNotSentTo($this->technician, TicketAssignedNotification::class);
});

test('a ticket is only given to an active technician', function (string $kind) {
    $ticket = Ticket::factory()->triaged()->create();

    $target = match ($kind) {
        'a regular user' => User::factory()->create(),
        'an administrator' => User::factory()->admin()->create(),
        'a deactivated technician' => User::factory()->technician()->inactive()->create(),
    };

    $this->actingAs(User::factory()->admin()->create())
        ->patch("/tickets/{$ticket->id}/assign", ['assignee_id' => $target->id])
        ->assertSessionHasErrors('assignee_id');

    expect($ticket->refresh()->assignee_id)->toBeNull();
})->with(['a regular user', 'an administrator', 'a deactivated technician']);

test('a regular user cannot give a ticket to anyone, even their own', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->for($user, 'requester')->triaged()->create();

    $this->actingAs($user)
        ->patch("/tickets/{$ticket->id}/assign", ['assignee_id' => $this->technician->id])
        ->assertForbidden();

    $this->actingAs($user)->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee('Assigner à…');

    expect($ticket->refresh()->assignee_id)->toBeNull();
});

test('a ticket that is not triaged or already closed cannot be given', function () {
    $admin = User::factory()->admin()->create();
    $untriaged = Ticket::factory()->pendingValidation()->create();
    $closed = Ticket::factory()->assignedTo($this->technician, TicketStatus::Closed)->create();
    $colleague = User::factory()->technician()->create();

    $this->actingAs($admin)->from("/tickets/{$untriaged->id}")
        ->patch("/tickets/{$untriaged->id}/assign", ['assignee_id' => $colleague->id])
        ->assertSessionHas('error');
    $this->actingAs($admin)->from("/tickets/{$closed->id}")
        ->patch("/tickets/{$closed->id}/assign", ['assignee_id' => $colleague->id])
        ->assertSessionHas('error');

    expect($untriaged->refresh()->assignee_id)->toBeNull()
        ->and($closed->refresh()->assignee_id)->toBe($this->technician->id);
});
