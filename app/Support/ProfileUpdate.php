<?php

namespace App\Support;

use App\Models\PemberiKerja;
use App\Models\PencariKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileUpdate
{
    public static function save(PemberiKerja|PencariKerja $user, Request $request, array $data): void
    {
        unset($data['foto_profil']);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $newFiles = [];
        $oldFiles = [];

        try {
            DB::transaction(function () use ($user, $request, $data, &$newFiles, &$oldFiles): void {
                $current = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());
                abort_unless($current->status_akun === 'aktif' && $current->status_verifikasi === 'terverifikasi', 403);

                if ($request->hasFile('foto_profil')) {
                    $oldFiles[] = $current->foto_profil;
                    $newFiles[] = $data['foto_profil'] = PrivateDocuments::store($request->file('foto_profil'), 'foto_profil');
                }

                $current->update($data);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newFiles);

            throw $exception;
        }

        Storage::disk('local')->delete(array_values(array_filter($oldFiles)));
        $user->refresh();
    }

    public static function photo(?string $path): StreamedResponse
    {
        if ($path && ! Storage::disk('local')->exists($path) && Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
        }

        return PrivateDocuments::response($path);
    }
}
