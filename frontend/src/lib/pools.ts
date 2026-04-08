export type PoolParticipant = {
  id: number;
  pool_id: number;
  user_id: number;
  shares: number;
  role: "manager" | "participant";
  user: {
    id: number;
    name: string;
    email: string;
  } | null;
};

export type Pool = {
  id: number;
  name: string;
  owner_user_id: number;
  owner: {
    id: number;
    name: string;
    email: string;
  } | null;
  total_budget: string;
  share_value: string;
  target_contest: number | null;
  strategy: unknown[];
  status: "planning" | "active" | "finished";
  participants?: PoolParticipant[];
};

export type SearchableUser = {
  id: number;
  name: string;
  email: string;
  roles: string[];
};

async function fetchWithAuth<T>(
  path: string,
  init?: RequestInit,
): Promise<T> {
  const response = await fetch(path, {
    ...init,
    headers: {
      "Content-Type": "application/json",
      ...(init?.headers ?? {}),
    },
    cache: "no-store",
  });

  if (!response.ok) {
    const body = (await response.json().catch(() => null)) as
      | { message?: string }
      | null;

    throw new Error(body?.message ?? "Não foi possível concluir a operação.");
  }

  return (await response.json()) as T;
}

export async function fetchPools() {
  return fetchWithAuth<{ items: Pool[] }>("/api/pools");
}

export async function fetchPool(poolId: number) {
  return fetchWithAuth<{ item: Pool }>(`/api/pools/${poolId}`);
}

export async function createPool(
  payload: {
    name: string;
    total_budget: number;
    share_value: number;
    target_contest?: number | null;
    status?: "planning" | "active" | "finished";
  },
) {
  return fetchWithAuth<Pool>("/api/pools", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function searchUsers(query: string) {
  const params = new URLSearchParams({ q: query });

  return fetchWithAuth<{ items: SearchableUser[] }>(`/api/users/search?${params.toString()}`);
}

export async function addParticipantToPool(
  poolId: number,
  payload: {
    user_id: number;
    shares: number;
    role: "manager" | "participant";
  },
) {
  return fetchWithAuth<{ item: PoolParticipant; items: PoolParticipant[] }>(
    `/api/pools/${poolId}/participants`,
    {
      method: "POST",
      body: JSON.stringify(payload),
    },
  );
}
