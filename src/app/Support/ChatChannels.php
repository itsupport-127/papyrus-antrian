<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Kanal chat staf (tetap di kode, tidak perlu tabel). Siapa boleh masuk ke kanal
 * ditentukan oleh role; semua user harus punya hak 'chat' (menu Hak Akses).
 */
class ChatChannels
{
    public const CHANNELS = [
        'umum' => ['label' => 'Umum', 'roles' => ['admin', 'operator', 'fotografer']],
        'cs' => ['label' => 'CS & Kasir', 'roles' => ['admin', 'operator']],
        'studio' => ['label' => 'Studio', 'roles' => ['admin', 'operator', 'fotografer']],
    ];

    /** Kanal yang boleh dibuka user ini: key => label. */
    public static function for(User $user): array
    {
        $out = [];
        foreach (self::CHANNELS as $key => $c) {
            if (in_array($user->role, $c['roles'], true)) {
                $out[$key] = $c['label'];
            }
        }

        return $out;
    }

    public static function can(User $user, string $channel): bool
    {
        return $user->hasPermission('chat') && array_key_exists($channel, self::for($user));
    }

    /** Handle untuk tag: nama huruf kecil tanpa spasi/simbol (mis. "Alya Farras" -> alyafarras). */
    public static function handle(User $user): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', Str::ascii($user->name))) ?: ('user' . $user->id);
    }

    /** Semua user yang boleh membaca kanal ini. */
    public static function members(string $channel): Collection
    {
        $roles = self::CHANNELS[$channel]['roles'] ?? [];

        return User::whereIn('role', $roles)->get()->filter(fn (User $u) => $u->hasPermission('chat'))->values();
    }

    /** Grup tag: key => [label, role]. 'semua' = seluruh anggota kanal. */
    public static function groups(): array
    {
        return [
            'semua' => ['Semua anggota kanal', null],
            'cs' => ['Semua CS & Kasir', 'operator'],
            'fotografer' => ['Semua fotografer', 'fotografer'],
            'admin' => ['Semua admin', 'admin'],
        ];
    }
}
