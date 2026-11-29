<?php

namespace App\Services;

use App\Models\UserPresence;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserPresenceService
{
    public const ONLINE_SECONDS = 120;

    /**
     * L'écriture passe par upsert afin de rester atomique à chaque requête.
     * Les événements Eloquent du trait HasSyncUuid ne sont donc pas déclenchés :
     * l'uuid doit être fourni explicitement, sans écraser un uuid déjà présent.
     */
    public function touch(Request $request): void
    {
        $connectedAt = $request->session()->get('presence_connected_at', now()->toDateTimeString());
        $request->session()->put('presence_connected_at', $connectedAt);

        $sessionHash = hash('sha256', $request->session()->getId());
        $uuidExistant = UserPresence::query()->where('session_hash', $sessionHash)->value('uuid');
        $colonnesMiseAJour = ['last_seen_at'];

        if ($uuidExistant === null || $uuidExistant === '') {
            $uuidExistant = (string) Str::uuid();
            $colonnesMiseAJour[] = 'uuid';
        }

        $attributs = UuidForeignKeyResolver::pivotAttributes('user_presences', [
            'user_id' => $request->user()->id,
            'user_uuid' => $request->user()->uuid,
        ]);
        $colonnesMiseAJour = array_merge($colonnesMiseAJour, array_keys($attributs));

        UserPresence::query()->upsert([
            array_merge([
                'session_hash' => $sessionHash,
                'uuid' => $uuidExistant,
                'connected_at' => $connectedAt,
                'last_seen_at' => now(),
            ], $attributs),
        ], ['session_hash'], $colonnesMiseAJour);
    }

    public function forget(string $sessionId): void
    {
        UserPresence::query()->whereKey(hash('sha256', $sessionId))->delete();
    }
}
