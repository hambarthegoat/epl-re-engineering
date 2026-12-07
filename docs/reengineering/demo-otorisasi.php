<?php

/*
 * Demo aturan otorisasi jejaring sosial: versi lama vs versi baru.
 *
 * Skrip yang sama dijalankan di kedua container:
 *
 *   docker exec project-social-network-laravel-filament-app-1 php docs/reengineering/demo-otorisasi.php
 *   docker cp docs/reengineering/demo-otorisasi.php social-network-before:/tmp/demo-otorisasi.php
 *   docker exec social-network-before php /tmp/demo-otorisasi.php
 *
 * Setiap percobaan memakai akun sementara di dalam satu transaksi database yang
 * di-rollback di akhir, jadi data aplikasi tidak berubah.
 */

chdir('/var/www/html');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Moderation\Actions\DecideReport;
use Liberu\SocialNetwork\Moderation\Models\ModerationReport;
use Liberu\SocialNetwork\Profiles\Actions\UpdateProfile;
use Liberu\SocialNetwork\Profiles\Actions\UpdateVerificationStatus;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\DeletePublication;

/** Membuat akun dan profil sementara. */
$member = function (string $name, string $state = 'active'): array {
    $user = User::query()->forceCreate([
        'name' => $name,
        'email' => Str::uuid().'@demo.test',
        'password' => Hash::make(Str::random(32)),
    ]);
    $profile = Profile::query()->create([
        'id' => (string) Str::uuid(),
        'user_id' => $user->getKey(),
        'handle' => 'demo_'.Str::lower(Str::random(8)),
        'visibility' => 'public',
        'lifecycle_state' => 'active',
    ]);
    // Ditulis tanpa event, agar penjaga lifecycle versi baru tidak ikut menilai persiapan demo.
    $profile->forceFill(['lifecycle_state' => $state])->saveQuietly();

    return [$user, $profile];
};

/** Menjalankan satu percobaan sebagai pengguna tertentu dan mencetak hasilnya. */
$attempt = function (string $label, User $as, callable $action, string $expected): void {
    Auth::setUser($as);

    try {
        $action();
        $result = 'BERHASIL';
    } catch (AuthorizationException) {
        $result = 'DITOLAK';
    } catch (Throwable $error) {
        $result = 'ERROR '.class_basename($error);
    }

    printf("  %-58s %-10s (seharusnya %s)\n", $label, $result, $expected);
};

$post = fn (Profile $author, string $body) => app(CreatePublication::class)
    ->handle($author, ['kind' => 'post', 'audience' => 'public', 'body' => $body]);

echo PHP_EOL.'Aplikasi: '.config('app.name').' ('.config('app.url').')'.PHP_EOL.PHP_EOL;

DB::beginTransaction();

try {
    [$authorUser, $author] = $member('Penulis Demo');
    [$intruderUser, $intruder] = $member('Anggota Lain');
    [$suspendedUser, $suspended] = $member('Anggota Tersuspend', 'suspended');

    Auth::setUser($authorUser);
    $othersPost = $post($author, 'Post milik Penulis Demo');
    $ownPost = $post($author, 'Post lain milik Penulis Demo');
    $report = ModerationReport::query()->create([
        'id' => (string) Str::uuid(),
        'reporter_profile_id' => $intruder->getKey(),
        'target_type' => 'publication',
        'target_id' => $othersPost->getKey(),
        'reason' => 'spam',
        'state' => 'open',
    ]);

    $attempt('1. Anggota menghapus post milik orang lain', $intruderUser,
        fn () => app(DeletePublication::class)->handle($intruder, $othersPost), 'DITOLAK');
    $attempt('2. Anggota biasa memutus laporan moderasi', $intruderUser,
        fn () => app(DecideReport::class)->handle($intruder, $report, 'dismiss'), 'DITOLAK');
    $attempt('3. Anggota memverifikasi profilnya sendiri', $intruderUser,
        fn () => app(UpdateVerificationStatus::class)->handle($intruder, 'verified'), 'DITOLAK');
    $attempt('4. Anggota tersuspend membuat post', $suspendedUser,
        fn () => $post($suspended, 'Masih bisa posting?'), 'DITOLAK');
    $attempt('5. Anggota tersuspend mencabut suspend-nya sendiri', $suspendedUser,
        fn () => app(UpdateProfile::class)->handle($suspended, ['lifecycle_state' => 'active']), 'DITOLAK');
    $attempt('6. Penulis menghapus post miliknya sendiri', $authorUser,
        fn () => app(DeletePublication::class)->handle($author, $ownPost), 'BERHASIL');
} finally {
    DB::rollBack();
}

echo PHP_EOL.'Selesai. Semua perubahan di-rollback.'.PHP_EOL;
