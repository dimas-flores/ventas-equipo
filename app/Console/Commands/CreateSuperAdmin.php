<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-superadmin';

    protected $description = 'Crea el primer superadministrador del sistema';

    public function handle(): int
    {
        if ($this->superAdminExists()) {
            $this->error('Ya existe un superadministrador. El comando no realizó cambios.');

            return self::FAILURE;
        }

        $name = $this->askValid(
            'Nombre de usuario',
            ['required', 'string', 'max:255', Rule::unique('users', 'name')],
            'superadmin'
        );
        $email = $this->askValid(
            'Correo electrónico',
            ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')]
        );
        $password = $this->askPassword();

        $user = DB::transaction(function () use ($name, $email, $password): User {
            if ($this->superAdminExists()) {
                throw new \RuntimeException('Ya existe un superadministrador.');
            }

            $role = Role::findOrCreate('superadmin');
            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->email_verified_at = now();
            $user->save();
            $user->syncRoles([$role]);

            return $user;
        });

        $this->newLine();
        $this->info("Superadministrador creado: {$user->name} ({$user->email})");
        $this->warn('Guarda sus credenciales en un lugar seguro. Este comando ya no podrá crear otro superadministrador.');

        return self::SUCCESS;
    }

    /**
     * @param  array<int, mixed>  $rules
     */
    private function askValid(string $question, array $rules, ?string $default = null): string
    {
        do {
            $value = trim((string) $this->ask($question, $default));
            $validator = Validator::make(['value' => $value], ['value' => $rules]);

            if ($validator->fails()) {
                $this->error($validator->errors()->first('value'));
            }
        } while ($validator->fails());

        return $value;
    }

    private function askPassword(): string
    {
        do {
            $password = (string) $this->secret('Contraseña (mínimo 8 caracteres, con letras y números)');
            $confirmation = (string) $this->secret('Confirmar contraseña');
            $validator = Validator::make(
                [
                    'password' => $password,
                    'password_confirmation' => $confirmation,
                ],
                [
                    'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
                ]
            );

            if ($validator->fails()) {
                $this->error($validator->errors()->first('password'));
            }
        } while ($validator->fails());

        return $password;
    }

    private function superAdminExists(): bool
    {
        return User::whereHas(
            'roles',
            fn ($query) => $query->where('name', 'superadmin')
        )->exists();
    }
}
