<?php
namespace App\Interfaces;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface AdminRepositoryInterface{

    public function index(): Collection;
    public function store(array $data): User;
    public function destroy(int $id): void;


}
