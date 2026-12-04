<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Exception\HttpException;


use App\Models\Reservation;
use App\Models\User;
use App\Repositories\CampaignRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReservationService
{
    public function __construct(
        protected ReservationRepository $repository,
        protected CampaignRepository $campaigns,
        protected TicketRepository $tickets,
        protected UserRepository $users,
    ) {}

    // Always lock campaign before reservations and tickets, including expiration.
    public function expireLocked(int $campaignId): void
    {
        foreach ($this->repository->expiredLocked($campaignId) as $reservation) {
            $this->tickets->release($reservation->id);
            $this->repository->expire($reservation);
        }
    }

    public function sweep(): void
    {
        foreach ($this->repository->expiredCampaignIds() as $id) {
            DB::transaction(function () use ($id) {
                $this->campaigns->lock($id);
                $this->expireLocked($id);
            }, 3);
        }
    }

    public function open(object $campaign): bool
    {
        $today = now('America/Sao_Paulo')->toDateString();

        return $campaign->status === 'ativa' &&
            $today >= $campaign->starts &&
            $today <= $campaign->ends &&
            !$this->users->isSuspended($campaign->owner_id);
    }

    public function store(int $campaignId, array $numbers, User $user): int
    {
        Gate::forUser($user)->authorize('create', Reservation::class);
        $this->sweep();

        return DB::transaction(function () use ($campaignId, $numbers, $user) {
            $campaign = $this->campaigns->lock($campaignId);
            if (!$campaign) {
                throw new HttpException(404);
            }
            if (!($this->open($campaign) && (int) $campaign->owner_id !== $user->id)) {
                throw new HttpException(409, 'Campanha indisponível para reserva.');
            }
            $this->expireLocked($campaignId);
            if ($this->tickets->availableCount($campaignId, $numbers) !== count($numbers)) {
                throw new HttpException(409, 'Um dos números ficou indisponível. Atualize sua seleção.');
            }
            $reservation = $this->repository->storeForUser(
                $user->id,
                $campaignId,
                $numbers,
                $campaign->price * count($numbers),
            );
            $this->tickets->assign($campaignId, $numbers, $reservation->id);

            return $reservation->id;
        }, 3);
    }

    public function confirm(int $id, User $user): void
    {
        $this->sweep();
        $reservation = $this->repository->owned($id, $user->id);
        if (!$reservation) {
            throw new HttpException(404);
        }
        Gate::forUser($user)->authorize('confirm', $reservation);
        DB::transaction(function () use ($reservation, $user) {
            $campaign = $this->campaigns->lock($reservation->campaign_id);
            if (!($campaign && $this->open($campaign))) {
                throw new HttpException(409, 'Campanha indisponível.');
            }
            if (!$this->repository->confirm($reservation->id)) {
                throw new HttpException(409, 'Reserva vencida ou já confirmada.');
            }
        }, 3);
    }

    public function mine(int $userId)
    {
        $this->sweep();

        return $this->repository->mine($userId);
    }
}
