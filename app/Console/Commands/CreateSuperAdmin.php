<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'kidlink:create-super-admin {email} {--first=} {--last=}';

    // Supplies the translated command summary to the CLI help screen.
    public function __construct()
    {
        $this->description = __('school_year.command.description');

        parent::__construct();
    }

    // Creates an active Super Admin from validated options and hidden password prompts.
    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $first = trim($this->option('first') ?? __('school_year.command.default_first'));
        $last = trim($this->option('last') ?? __('school_year.command.default_last'));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error(__('school_year.command.invalid_email'));

            return self::FAILURE;
        }

        if ($first === '' || $last === '' || mb_strlen($first) > 255 || mb_strlen($last) > 255) {
            $this->error(__('school_year.command.invalid_name'));

            return self::FAILURE;
        }

        if (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->error(__('school_year.command.duplicate'));

            return self::FAILURE;
        }

        $password = $this->secret(__('school_year.command.password'), false);
        $confirmation = $this->secret(__('school_year.command.confirm_password'), false);
        $minimumLength = config('kidlink.ui.password_min_length');

        if (! is_string($password) || mb_strlen($password) < $minimumLength) {
            $this->error(__('school_year.command.short_password', ['min' => $minimumLength]));

            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error(__('school_year.command.password_mismatch'));

            return self::FAILURE;
        }

        try {
            User::create([
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->error(__('school_year.command.duplicate'));

            return self::FAILURE;
        }

        $this->info(__('school_year.command.created', ['email' => $email]));

        return self::SUCCESS;
    }
}
