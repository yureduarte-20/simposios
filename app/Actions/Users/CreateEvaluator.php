<?php

namespace App\Actions\Users;

use App\Models\User;

class CreateEvaluator
{
    public function __construct(private readonly CreateUser $createUser) {}

    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function handle(array $attributes): User
    {
        return $this->createUser->handle($attributes, 'evaluator');
    }
}
