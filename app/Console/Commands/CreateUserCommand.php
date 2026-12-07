<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-user
        {--name= : Nome completo do usuário}
        {--email= : E-mail do usuário}
        {--password= : Senha de acesso (mínimo 8 caracteres)}
        {--role= : Tipo de usuário (admin ou evaluator)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cria um novo usuário e vincula seu papel de acesso (admin ou evaluator).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->option('name') ?? text(
            label: 'Nome completo',
            placeholder: 'Ex: Maria Silva',
            required: 'Informe o nome do usuário.',
            validate: fn (string $value): ?string => mb_strlen(trim($value)) < 2
                ? 'O nome deve ter pelo menos 2 caracteres.'
                : null,
        );

        $email = $this->option('email') ?? text(
            label: 'E-mail',
            placeholder: 'usuario@instituicao.edu.br',
            required: 'Informe o e-mail do usuário.',
            validate: function (string $value): ?string {
                $normalized = Str::lower(trim($value));

                if (! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
                    return 'Informe um endereço de e-mail válido.';
                }

                if (User::query()->where('email', $normalized)->exists()) {
                    return 'Já existe um usuário cadastrado com este e-mail.';
                }

                return null;
            },
        );

        $password = $this->option('password');

        if ($password === null) {
            $password = password(
                label: 'Senha',
                placeholder: 'Mínimo de 8 caracteres',
                required: 'Informe a senha de acesso.',
                validate: fn (string $value): ?string => mb_strlen($value) < 8
                    ? 'A senha deve ter pelo menos 8 caracteres.'
                    : null,
            );

            password(
                label: 'Confirme a senha',
                required: 'Confirme a senha de acesso.',
                validate: fn (string $value): ?string => $value !== $password
                    ? 'As senhas não conferem.'
                    : null,
            );
        }

        $role = $this->option('role') ?? select(
            label: 'Tipo de usuário',
            options: [
                'admin' => 'Administrador (admin)',
                'evaluator' => 'Avaliador (evaluator)',
            ],
            default: 'evaluator',
        );

        $normalized = [
            'name' => trim((string) $name),
            'email' => Str::lower(trim((string) $email)),
            'password' => (string) $password,
            'role' => Str::lower(trim((string) $role)),
        ];

        $validator = Validator::make(
            data: $normalized,
            rules: [
                'name' => ['required', 'string', 'min:2', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
                'role' => ['required', 'string', 'in:admin,evaluator'],
            ],
            messages: [
                'name.required' => 'Informe o nome do usuário.',
                'name.min' => 'O nome deve ter pelo menos 2 caracteres.',
                'email.required' => 'Informe o e-mail do usuário.',
                'email.email' => 'Informe um endereço de e-mail válido.',
                'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
                'password.required' => 'Informe a senha de acesso.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'role.required' => 'Selecione o tipo de usuário.',
                'role.in' => 'Tipo de usuário inválido. Valores permitidos: admin ou evaluator.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($normalized): User {
            Role::firstOrCreate([
                'name' => $normalized['role'],
                'guard_name' => 'web',
            ]);

            $user = User::create([
                'name' => $normalized['name'],
                'email' => $normalized['email'],
                'password' => $normalized['password'],
                'email_verified_at' => now(),
            ]);

            $user->assignRole($normalized['role']);

            return $user;
        });

        $this->info('Usuário criado com sucesso.');
        $this->table(
            ['ID', 'Nome', 'E-mail', 'Tipo'],
            [[$user->id, $user->name, $user->email, $normalized['role']]],
        );

        return self::SUCCESS;
    }
}
