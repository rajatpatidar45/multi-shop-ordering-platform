<?php
namespace App\Repositories;

use App\Interfaces\AdminRepositoryInterface;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

class AdminRepository implements AdminRepositoryInterface {

    public function index(): Collection
    {
        return User::query()
            ->whereIn('role', [
                Constants::USER_TYPE_SUPER_ADMIN,
                Constants::USER_TYPE_SHOP_ADMIN,
            ])
            ->latest()
            ->get();
    }

    public function store(array $data): User
    {
        return User::query()->create($data);
    }

    public function destroy(int $id): void
    {
        $user = User::query()->find($id);

        if (! $user) {
            throw new RuntimeException('User not found.');
        }

        $user->delete();
    }
}
