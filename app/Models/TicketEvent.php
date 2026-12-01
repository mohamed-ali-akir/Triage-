<?php

namespace App\Models;

use App\Enums\TicketEventType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'type', 'old_value', 'new_value'])]
class TicketEvent extends Model
{
    // History lines are written once and never updated.
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TicketEventType::class,
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * The person who made the change, or null when the system did.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  array{categories: array<int|string, string>, users: array<int|string, string>}|null  $names  from namesFor()
     */
    public function oldLabel(?array $names = null): ?string
    {
        return $this->labelFor($this->old_value, $names);
    }

    /**
     * @param  array{categories: array<int|string, string>, users: array<int|string, string>}|null  $names  from namesFor()
     */
    public function newLabel(?array $names = null): ?string
    {
        return $this->labelFor($this->new_value, $names);
    }

    /**
     * The names of the categories and accounts a whole history refers to, read in two queries:
     * without them, each assignment or category change of the history cost one query per value.
     *
     * @param  iterable<TicketEvent>  $events
     * @return array{categories: array<int|string, string>, users: array<int|string, string>}
     */
    public static function namesFor(iterable $events): array
    {
        $categoryIds = [];
        $userIds = [];

        foreach ($events as $event) {
            $values = array_filter([$event->old_value, $event->new_value], fn (?string $value): bool => $value !== null);

            match ($event->type) {
                TicketEventType::CategoryChanged => array_push($categoryIds, ...$values),
                TicketEventType::Assigned => array_push($userIds, ...$values),
                default => null,
            };
        }

        return [
            'categories' => $categoryIds === [] ? [] : Category::query()->whereKey(array_unique($categoryIds))->pluck('name', 'id')->all(),
            'users' => $userIds === [] ? [] : User::query()->whereKey(array_unique($userIds))->pluck('name', 'id')->all(),
        ];
    }

    /**
     * Values are stored raw (enum value or id) so they stay usable for statistics.
     * This turns one of them into a text for the history screen.
     *
     * @param  array{categories: array<int|string, string>, users: array<int|string, string>}|null  $names
     */
    private function labelFor(?string $value, ?array $names): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($this->type) {
            TicketEventType::Created => null,
            TicketEventType::StatusChanged => TicketStatus::from($value)->label(),
            TicketEventType::PriorityChanged => TicketPriority::from($value)->label(),
            TicketEventType::CategoryChanged => ($names === null ? Category::query()->find($value)?->name : $names['categories'][$value] ?? null) ?? 'Catégorie supprimée',
            TicketEventType::Assigned => ($names === null ? User::query()->find($value)?->name : $names['users'][$value] ?? null) ?? 'Compte supprimé',
        };
    }
}
