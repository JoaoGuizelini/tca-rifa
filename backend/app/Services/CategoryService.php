<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Exception\HttpException;


use App\Repositories\BaseRepository;
use App\Repositories\CategoryRepository;
use Illuminate\Support\Facades\DB;

class CategoryService extends BaseService
{
    public function __construct(protected CategoryRepository $repository) {}

    protected function getRepository(): BaseRepository
    {
        return $this->repository;
    }

    public function store(array $data)
    {
        return DB::transaction(fn() => $this->repository->store($data));
    }

    public function update(array $data, int|string $id)
    {
        return DB::transaction(fn() => $this->repository->update($data, $id));
    }

    public function remove(int|string $id)
    {
        return DB::transaction(function () use ($id) {
            $category = $this->repository->findForUpdate($id);
            if ($category) {
                if ($this->repository->hasCampaigns($category)) {
                    throw new HttpException(409, 'Categoria em uso.');
                }
                $this->repository->remove($id);
            }
            return $category !== null;
        });
    }
}
