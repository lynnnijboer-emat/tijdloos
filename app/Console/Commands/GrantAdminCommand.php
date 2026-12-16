<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:grant-admin
    {email : The email address of the user}
    {--revoke : Remove admin panel access instead of granting it}')]
#[Description('Grant (or revoke) access to the admin panel for an existing user')]
class GrantAdminCommand extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email');

        if (! is_string($email)) {
            return self::INVALID;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("Geen gebruiker gevonden met e-mailadres {$email}.");

            return self::FAILURE;
        }

        $isAdmin = ! $this->option('revoke');

        if (! $isAdmin && $user->is_admin && ! User::query()->where('is_admin', true)->whereKeyNot($user->getKey())->exists()) {
            $this->error("{$user->email} is de laatste beheerder; ken eerst iemand anders beheerrechten toe.");

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => $isAdmin])->save();

        $this->info($isAdmin
            ? "{$user->email} heeft nu toegang tot het beheerpaneel."
            : "{$user->email} heeft geen toegang meer tot het beheerpaneel.");

        return self::SUCCESS;
    }
}
