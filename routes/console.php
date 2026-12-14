<?php

use App\Models\Event;
use App\Models\RecentOrder;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('admin:create {email}', function (string $email) {
    $password = (string) $this->secret('Password (minimal 12 karakter)');
    if (strlen($password) < 12) {
        $this->error('Password terlalu pendek.');

        return 1;
    }
    User::updateOrCreate(['email' => $email], ['name' => $email, 'password' => Hash::make($password)]);
    $this->info("Admin {$email} siap.");
})->purpose('Buat atau reset password admin');

Schedule::call(function () {
    Event::where('created_at', '<', now()->subDays(180))->delete();
    RecentOrder::where('ordered_at', '<', now()->subDays(7))->delete();
})->daily();
