<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Notifications\EvaluatorAddedNotification;

class CreateEvaluator
{
    public function __construct(private readonly CreateUser $createUser) {}

    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function handle(array $attributes): User
    {
        $evaluator = $this->createUser->handle($attributes, 'evaluator');
        $evaluator->notify(new EvaluatorAddedNotification($attributes['password']));

        return $evaluator;
    }
}
