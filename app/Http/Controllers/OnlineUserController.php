<?php

namespace App\Http\Controllers;

use App\Models\ParametreSociete;
use App\Models\Role;
use App\Models\User;
use App\Models\UserPresence;
use App\Services\OnlineUsersVisibilityService;
use App\Services\UserPresenceService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class OnlineUserController extends Controller
{
    public function __construct(private OnlineUsersVisibilityService $visibility) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $this->visibility->canView($user), 403);

        $presenceTable = (new UserPresence)->getTable();
        $hasUserUuid = UuidForeignKeyResolver::hasColumn($presenceTable, 'user_uuid');

        $presences = UserPresence::query()
            ->select(UuidForeignKeyResolver::existingColumns($presenceTable, ['user_uuid', 'user_id', 'connected_at']))
            ->where('last_seen_at', '>', now()->subSeconds(UserPresenceService::ONLINE_SECONDS))
            ->get();

        $primaryKeys = $presences
            ->map(fn (UserPresence $presence): ?string => $this->presenceKey($presence, $hasUserUuid))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $resolvedUsers = $this->usersForKeys($primaryKeys);

        $fallbackKeys = $presences
            ->filter(fn (UserPresence $presence): bool => $hasUserUuid
                && filled($presence->user_uuid)
                && ! $resolvedUsers->has((string) $presence->user_uuid)
                && filled($presence->user_id))
            ->map(fn (UserPresence $presence): string => $this->legacyUserKey($presence))
            ->unique()
            ->values()
            ->all();

        if ($fallbackKeys !== []) {
            $resolvedUsers = $resolvedUsers->merge($this->usersForKeys($fallbackKeys));
        }

        $users = $presences
            ->groupBy(function (UserPresence $presence) use ($hasUserUuid, $resolvedUsers): ?string {
                $key = $hasUserUuid && filled($presence->user_uuid)
                    ? (string) $presence->user_uuid
                    : null;

                if (! $key || ! $resolvedUsers->has($key)) {
                    $key = filled($presence->user_id) ? $this->legacyUserKey($presence) : null;
                }

                return $key;
            })
            ->map(function ($group, mixed $key) use ($user, $resolvedUsers): ?array {
                $resolved = is_string($key) ? $resolvedUsers->get($key) : null;

                if (! $resolved) {
                    return null;
                }

                $roles = $resolved->activeRoles;
                $isSuperAdmin = ! $resolved->authenticatable_type || $roles->contains('name', 'super_admin');
                $connectedAt = $group->pluck('connected_at')->filter()->sort()->first();

                return [
                    'id' => $resolved->id,
                    'name' => $resolved->nom_complet ?: $resolved->name,
                    'role' => $isSuperAdmin ? 'Super utilisateur' : ($roles->pluck('display_name')->filter()->join(', ') ?: ($resolved->role ?: 'Utilisateur')),
                    'connected_at' => $connectedAt?->toIso8601String(),
                    'is_self' => $resolved->id === $user->id,
                ];
            })
            ->filter()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json(['count' => $users->count(), 'users' => $users])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Résoudre les utilisateurs en une seule requête à partir des clés UUID.
     *
     * @param  list<string>  $keys
     */
    private function usersForKeys(array $keys): Collection
    {
        if ($keys === []) {
            return collect();
        }

        $keyColumn = UuidForeignKeyResolver::keyColumn('users');

        return collect(
            User::query()
                ->with(['activeRoles', 'authenticatable'])
                ->whereIn($keyColumn, array_values(array_unique($keys)))
                ->get()
                ->keyBy(fn (User $resolved): string => (string) ($keyColumn === 'uuid' ? $resolved->uuid : $resolved->getKey()))
                ->all()
        );
    }

    private function presenceKey(UserPresence $presence, bool $hasUserUuid): ?string
    {
        if ($hasUserUuid && filled($presence->user_uuid)) {
            return (string) $presence->user_uuid;
        }

        return filled($presence->user_id) ? $this->legacyUserKey($presence) : null;
    }

    /**
     * Réparer un UUID manquant depuis l'identifiant legacy, sans l'utiliser
     * comme source de vérité lorsque l'UUID est présent.
     */
    private function legacyUserKey(UserPresence $presence): string
    {
        $uuid = UuidForeignKeyResolver::uuidForId('users', $presence->user_id);

        return (string) ($uuid ?: $presence->user_id);
    }

    /**
     * Lister les rôles actifs pouvant être autorisés à voir les connexions.
     */
    public function roles(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $societe = $this->activeSociete();

        return response()->json([
            'roles' => $this->availableRoles(),
            'selected' => $societe?->presence_visible_roles ?? [],
            'societe' => $societe ? ['id' => $societe->id, 'nom' => $societe->nom] : null,
        ]);
    }

    /**
     * Enregistrer les rôles autorisés à voir les connexions sur la société active.
     */
    public function updateRoles(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'roles' => ['present', 'array'],
            'roles.*' => ['string', 'max:100', 'exists:roles,name'],
        ]);

        $societe = $this->activeSociete();

        if (! $societe) {
            return response()->json(['message' => 'Aucune société active à configurer.'], 422);
        }

        $roles = array_values(array_unique($validated['roles'] ?? []));
        $societe->update(['presence_visible_roles' => $roles]);

        return response()->json([
            'message' => 'Visibilité mise à jour.',
            'selected' => $roles,
        ]);
    }

    /**
     * Rôles actifs proposés dans le réglage de visibilité.
     */
    private function availableRoles(): \Illuminate\Support\Collection
    {
        return Role::query()
            ->where('is_active', true)
            ->orderBy('level')
            ->orderBy('name')
            ->get(['id', 'name', 'display_name', 'level', 'is_system']);
    }

    private function activeSociete(): ?ParametreSociete
    {
        return ParametreSociete::query()->where('is_active', true)->first()
            ?? ParametreSociete::query()->first();
    }

    public function heartbeat(): Response
    {
        UserPresence::query()->where('last_seen_at', '<', now()->subDay())->delete();

        return response()->noContent();
    }
}
