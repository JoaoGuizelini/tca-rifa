<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Exception\HttpException;


use App\Models\Campaign;
use App\Models\User;
use App\Repositories\CampaignRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\TicketRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CampaignService
{
    public function __construct(
        protected CampaignRepository $repository,
        protected ReservationService $reservations,
        protected ReservationRepository $participations,
        protected TicketRepository $tickets,
        protected PermissionService $permissions,
    ) {}

    public function all(array $filters = [])
    {
        $this->reservations->sweep();

        return $this->repository->catalogAll($filters);
    }

    public function find(int $id, User $user): object
    {
        $campaign = $this->repository->detail($id);
        if (!$campaign) {
            throw new HttpException(404);
        }
        if (!Gate::forUser($user)->allows('view', [Campaign::class, $campaign])) {
            throw new HttpException(404);
        }

        return $campaign;
    }

    public function detail(int $id, User $user): array
    {
        $this->reservations->sweep();
        $campaign = $this->find($id, $user);

        return [
            'campaign' => $campaign,
            'tickets' => $this->tickets->forCampaign($id),
            'open' => $this->reservations->open($campaign),
        ];
    }

    public function store(array $data, User $user): array
    {
        Gate::forUser($user)->authorize('create', Campaign::class);

        return $this->save($data, null, $user);
    }

    public function update(array $data, int $id, User $user): array
    {
        return $this->save($data, $id, $user);
    }

    protected function save(array $data, ?int $id, User $user): array
    {
        if (count($data['photos'] ?? []) > 1) {
            throw new HttpException(422, 'Envie somente uma foto por campanha.');
        }
        $uploaded = [];
        try {
            return DB::transaction(function () use ($data, $id, $user, &$uploaded) {
                $campaign = $id ? $this->repository->lock($id, $user->id) : null;
                if ($id) {
                    if (!$campaign) {
                        throw new HttpException(404);
                    }
                    Gate::forUser($user)->authorize('update', [Campaign::class, $campaign]);
                    if (!in_array($campaign->status, ['rascunho', 'rejeitada'], true)) {
                        throw new HttpException(409, 'Edição permitida em rascunhos ou campanhas rejeitadas.');
                    }
                }
                $photos = array_slice($campaign?->photos ?? [], 0, 1);
                if (!empty($data['photos'])) {
                    $photos = [];
                    foreach ($data['photos'] as $file) {
                        $uploaded[] = $path = $file->store('campanhas', 'local');
                        $photos[] = '/api/fotos/' . basename($path);
                    }
                }
                $data['photos'] = $photos;
                $data['status'] = 'rascunho';
                $data['reason'] = null;
                $saved = $campaign
                    ? $this->repository->saveChanges($campaign, $data)
                    : $this->repository->storeDraft($data, $user->id);

                return ['id' => $saved->id];
            });
        } catch (\Throwable $error) {
            foreach ($uploaded as $path) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public function change(int $id, array $data, User $user): array
    {
        return DB::transaction(function () use ($id, $data, $user) {
            $campaign = $this->repository->lock($id, $user->id);
            if (!$campaign) {
                throw new HttpException(404);
            }
            Gate::forUser($user)->authorize('change', [Campaign::class, $campaign]);
            $states = [
                'enviar' => [['rascunho', 'rejeitada'], 'pendente'],
                'cancelar' => [['rascunho', 'pendente', 'rejeitada', 'ativa'], 'cancelada'],
                'resultado' => [['ativa'], 'encerrada'],
            ];
            [$allowed, $target] = $states[$data['action']];
            if (!in_array($campaign->status, $allowed, true)) {
                throw new HttpException(409, 'Transição inválida.');
            }
            $this->reservations->expireLocked($id);
            $updates = ['status' => $target];
            if ($data['action'] === 'cancelar') {
                if ($this->participations->hasActive($id)) {
                    throw new HttpException(409, 'Há participações ou reservas vigentes.');
                }
            }
            if ($data['action'] === 'resultado') {
                if (now('America/Sao_Paulo')->toDateString() <= $campaign->ends) {
                    throw new HttpException(409, 'Aguarde o fim do período.');
                }
                $numbers = $this->tickets->confirmedNumbers($id);
                if ($numbers === []) {
                    throw new HttpException(422, 'Não há números com participação confirmada para sortear.');
                }
                $updates['winner'] = $numbers[random_int(0, count($numbers) - 1)];
            }
            $this->repository->saveChanges($campaign, $updates);

            return ['status' => $target];
        });
    }

    public function owned(int $userId)
    {
        return $this->repository->owned($userId);
    }

    public function photo(string $name, User $user): string
    {
        if (!preg_match('/^[a-zA-Z0-9]+\.(jpg|jpeg|png|webp)$/i', $name)) {
            throw new HttpException(404);
        }
        if (
            !$this->repository->photoVisible(
                $name,
                $user,
                $this->permissions->isAuthorized('campaign.viewPrivate', $user),
            )
        ) {
            throw new HttpException(404);
        }

        return 'campanhas/' . $name;
    }
}
