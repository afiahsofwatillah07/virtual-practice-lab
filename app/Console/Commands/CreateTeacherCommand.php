<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateTeacherCommand extends Command
{
    protected $signature = 'vpl:create-teacher';

    protected $description = 'Membuat akun guru Virtual Practice Lab secara aman melalui input interaktif.';

    public function handle(): int
    {
        $this->info('=== Provisioning Akun Guru Virtual Practice Lab ===');

        $name = trim((string) $this->ask('Nama lengkap guru'));
        $email = strtolower(trim((string) $this->ask('Email guru')));
        $nip = trim((string) $this->ask('NIP (opsional, tekan Enter untuk melewati)', ''));
        $specialty = trim((string) $this->ask('Bidang keahlian / Mata pelajaran utama', 'Rekayasa Perangkat Lunak'));
        $password = (string) $this->secret('Password guru (minimal 8 karakter)');
        $passwordConfirmation = (string) $this->secret('Konfirmasi password guru');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => ['required', 'string', 'min:3', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $teacher = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'teacher',
            'nip' => $nip !== '' ? $nip : null,
            'specialty' => $specialty !== '' ? $specialty : null,
        ]);

        $this->info("Akun guru berhasil dibuat: {$teacher->name} ({$teacher->email}).");
        return self::SUCCESS;
    }
}
