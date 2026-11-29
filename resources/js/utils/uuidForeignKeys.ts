/**
 * Frontend counterpart of App\Services\UuidForeignKeyResolver.
 *
 * The backend dropped integer foreign-key columns: payloads must carry
 * `<relation>_uuid` values. Uuids are resolved from the lists already loaded
 * in each screen (the compact endpoints now expose `uuid` as well).
 */

type Identifiable = {
    id?: string | number | null;
    uuid?: string | null;
};

type UuidList = Identifiable[] | null | undefined;

function sameValue(left: unknown, right: unknown): boolean {
    return left !== null && left !== undefined && right !== null && right !== undefined && String(left) === String(right);
}

/** Find a loaded record by its integer id. */
export function findById(list: UuidList, id: unknown): Identifiable | undefined {
    if (!Array.isArray(list) || id === null || id === undefined || id === '') {
        return undefined;
    }

    return list.find((item) => item && sameValue(item.id, id));
}

/** Resolve the uuid of a record from its integer id. */
export function uuidForId(list: UuidList, id: unknown): string | null {
    return findById(list, id)?.uuid ?? null;
}

/** Prefer UUIDs for URLs and payload identifiers when available. */
export function routeIdentifier(record: Identifiable | null | undefined): string | number | null {
    if (!record) {
        return null;
    }

    return record.uuid || record.id || null;
}

/** Resolve integer ids of a record list from its uuid. */
export function idForUuid(list: UuidList, uuid: unknown): string | number | null {
    if (!Array.isArray(list) || uuid === null || uuid === undefined || uuid === '') {
        return null;
    }

    return list.find((item) => item && sameValue(item.uuid, uuid))?.id ?? null;
}

/** Resolve a list of integer ids to uuids, skipping unresolved values. */
export function uuidsForIds(list: UuidList, ids: unknown): string[] {
    if (!Array.isArray(ids)) {
        return [];
    }

    return ids.map((id) => uuidForId(list, id)).filter((uuid): uuid is string => Boolean(uuid));
}

/**
 * Fill missing `<relation>_uuid` fields in a payload from the corresponding
 * `<relation>_id` fields and the supplied loaded lists.
 *
 * @param data Payload to complete (mutated in place and returned).
 * @param map  Relation name => loaded list, e.g. { client: clients, agence: agences }.
 */
export function resolveUuids<T extends Record<string, unknown>>(data: T, map: Record<string, UuidList>): T {
    for (const [relation, list] of Object.entries(map)) {
        const idKey = `${relation}_id`;
        const uuidKey = `${relation}_uuid`;

        if (data[uuidKey] === null || data[uuidKey] === undefined || data[uuidKey] === '') {
            data[uuidKey] = uuidForId(list, data[idKey]);
        }
    }

    return data;
}

/** Non-mutating variant of resolveUuids(). */
export function withUuids<T extends Record<string, unknown>>(data: T, map: Record<string, UuidList>): T {
    return resolveUuids({ ...data }, map);
}

export const uuidForeignKeys = {
    findById,
    uuidForId,
    idForUuid,
    uuidsForIds,
    routeIdentifier,
    resolveUuids,
    withUuids,
};

export default uuidForeignKeys;
