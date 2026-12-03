<?php

namespace App\Repositories;

use App\Models\Audit;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Organizer;
use App\Models\Reservation;
use App\Models\User;

class AuditRepository
{
    public const ENTITIES = [
        'campaign' => Campaign::class,
        'category' => Category::class,
        'organizer' => Organizer::class,
        'reservation' => Reservation::class,
        'user' => User::class,
    ];

    public function __construct(
        protected Audit $model,
        protected CampaignRepository $campaigns,
        protected CategoryRepository $categories,
        protected OrganizerRepository $organizers,
        protected ReservationRepository $reservations,
        protected UserRepository $users,
    ) {}

    public function audit(string $entity, int|string $id, array $filters = []): array
    {
        $repository = match ($entity) {
            'campaign' => $this->campaigns,
            'category' => $this->categories,
            'organizer' => $this->organizers,
            'reservation' => $this->reservations,
            'user' => $this->users,
        };

        return $this->serializePage($repository->audit($id, $filters));
    }

    public function all(array $filters): array
    {
        $query = $this->model->newQuery()->with('user:id,name');
        if (!empty($filters['entity'])) {
            $query->where('auditable_type', self::ENTITIES[$filters['entity']]);
        }
        if (!empty($filters['entity_id'])) {
            $query->where('auditable_id', $filters['entity_id']);
        }
        if (!empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }
        $page = $query->orderByDesc('id')->paginate(20, ['*'], 'page', $filters['page'] ?? 1);

        return $this->serializePage($page);
    }

    protected function serializePage(
        \Illuminate\Contracts\Pagination\LengthAwarePaginator $page,
    ): array {
        return [
            'data' => $page
                ->getCollection()
                ->map(
                    fn(Audit $audit) => [
                        'id' => $audit->id,
                        'event' => $audit->event,
                        'entity' =>
                            array_search($audit->auditable_type, self::ENTITIES, true) ?: 'unknown',
                        'entity_id' => $audit->auditable_id,
                        'actor' => $audit->user
                            ? ['id' => $audit->user_id, 'name' => $audit->user->name]
                            : null,
                        'old_values' => $audit->old_values,
                        'new_values' => $audit->new_values,
                        'created_at' => $audit->created_at?->toIso8601String(),
                    ],
                )
                ->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}
