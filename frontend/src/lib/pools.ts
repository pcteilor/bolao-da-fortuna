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

export type PoolParticipantSummary = {
  total_shares: number;
  total_participants: number;
  total_managers: number;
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
  strategy: StrategyEntry[];
  status: "planning" | "active" | "finished";
  participants?: PoolParticipant[];
  participant_summary?: PoolParticipantSummary;
};

export type SearchableUser = {
  id: number;
  name: string;
  email: string;
  roles: string[];
};

export type StrategyEntry = {
  type: number;
  quantity: number;
  cost: number;
};

export type StrategyResponse = {
  budget: number;
  strategy: StrategyEntry[];
  coverage: number;
  totalCost: number;
  remainder: number;
};

export type PoolBet = {
  id: number;
  pool_id: number | null;
  type: number;
  numbers: number[];
  numbers_hash: string;
  contest_number: number | null;
  cost: number;
  source: string;
  created_at: string;
};

export type PoolResult = {
  id: number;
  bet_id: number;
  draw_id: number;
  matches: number;
  prize_amount: number;
  bet_type: number;
  contest_number: number | null;
  draw_contest_number: number | null;
  draw_date: string | null;
  numbers: number[];
  drawn_numbers: number[];
  tier: "quadra" | "quina" | "sena" | null;
  hash: string | null;
};

export type DrawItem = {
  id: number;
  contest_number: number;
  draw_date: string | null;
  drawn_numbers: number[];
  accumulated: number;
  processed_at: string | null;
  prize_breakdown: unknown[];
};

export type DrawSyncStatus = {
  status: string;
  last_attempt: string | null;
  last_success: string | null;
  last_error: string;
  imported: number;
};

async function fetchWithAuth<T>(path: string, init?: RequestInit): Promise<T> {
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

export async function createPool(payload: {
  name: string;
  total_budget: number;
  share_value: number;
  target_contest?: number | null;
  status?: "planning" | "active" | "finished";
}) {
  return fetchWithAuth<Pool>("/api/pools", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function updatePool(
  poolId: number,
  payload: Partial<{
    name: string;
    total_budget: number;
    share_value: number;
    target_contest: number | null;
    status: "planning" | "active" | "finished";
    strategy: StrategyEntry[];
  }>,
) {
  return fetchWithAuth<Pool>(`/api/pools/${poolId}`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function searchUsers(query: string) {
  const params = new URLSearchParams({ q: query });

  return fetchWithAuth<{ items: SearchableUser[] }>(
    `/api/users/search?${params.toString()}`,
  );
}

export async function addParticipantToPool(
  poolId: number,
  payload: {
    user_id: number;
    shares: number;
    role: "manager" | "participant";
  },
) {
  return fetchWithAuth<{
    item: PoolParticipant;
    items: PoolParticipant[];
    summary: PoolParticipantSummary;
  }>(`/api/pools/${poolId}/participants`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function calculatePoolStrategy(
  poolId: number,
  payload: { budget?: number; persist?: boolean } = {},
) {
  return fetchWithAuth<{ item: Pool | null; strategy: StrategyResponse }>(
    `/api/pools/${poolId}/strategy`,
    {
      method: "POST",
      body: JSON.stringify(payload),
    },
  );
}

export async function fetchPoolBets(
  poolId: number,
  contestNumber?: number | null,
) {
  const params = new URLSearchParams();

  if (contestNumber) {
    params.set("contest_number", String(contestNumber));
  }

  const suffix = params.size > 0 ? `?${params.toString()}` : "";

  return fetchWithAuth<{ items: PoolBet[]; summary: { total_bets: number; total_cost: number } }>(
    `/api/pools/${poolId}/bets${suffix}`,
  );
}

export async function generatePoolBets(
  poolId: number,
  payload: {
    contest_number?: number | null;
    strategy?: StrategyEntry[];
    type?: number;
    quantity?: number;
    persist?: boolean;
  } = {},
) {
  return fetchWithAuth<{
    items: PoolBet[];
    summary: { total_generated: number; total_cost: number; contest_number: number | null };
  }>(`/api/pools/${poolId}/bets/generate`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchPoolResults(
  poolId: number,
  contestNumber?: number | null,
) {
  const params = new URLSearchParams();

  if (contestNumber) {
    params.set("contest_number", String(contestNumber));
  }

  const suffix = params.size > 0 ? `?${params.toString()}` : "";

  return fetchWithAuth<{
    items: PoolResult[];
    summary: { total_results: number; total_prizes: number; total_hits: number };
  }>(`/api/pools/${poolId}/results${suffix}`);
}

export async function checkPoolResults(
  poolId: number,
  payload: { contest_number?: number | null } = {},
) {
  return fetchWithAuth<{
    draw: DrawItem;
    items: PoolResult[];
    summary: { total_results: number; total_hits: number };
  }>(`/api/pools/${poolId}/results/check`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchDraws(limit = 12) {
  const params = new URLSearchParams({ limit: String(limit) });

  return fetchWithAuth<{ items: DrawItem[]; sync: DrawSyncStatus }>(
    `/api/results?${params.toString()}`,
  );
}

export async function syncDraws() {
  return fetchWithAuth<{
    status: string;
    imported: number;
    lastAttempt: string | null;
    lastSuccess: string | null;
    lastError: string;
  }>("/api/draws/sync", {
    method: "POST",
  });
}
