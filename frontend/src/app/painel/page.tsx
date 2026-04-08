"use client";

import { FormEvent, useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { fetchCurrentUser, logoutFromFrontend, type AuthUser } from "@/lib/auth";
import {
  addParticipantToPool,
  calculatePoolStrategy,
  checkPoolResults,
  createPool,
  fetchDraws,
  fetchPool,
  fetchPoolBets,
  fetchPoolResults,
  fetchPools,
  generatePoolBets,
  searchUsers,
  syncDraws,
  updatePool,
  type DrawItem,
  type DrawSyncStatus,
  type Pool,
  type PoolBet,
  type PoolResult,
  type SearchableUser,
} from "@/lib/pools";
import styles from "./page.module.css";

const emptyCreateForm = {
  name: "",
  totalBudget: "",
  shareValue: "",
  targetContest: "",
};

const emptySettingsForm = {
  name: "",
  totalBudget: "",
  shareValue: "",
  targetContest: "",
  status: "planning" as "planning" | "active" | "finished",
};

function currency(value: number | string) {
  return new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  }).format(Number(value || 0));
}

function dateTime(value?: string | null) {
  if (!value) {
    return "Não informado";
  }

  const date = new Date(value);

  return Number.isNaN(date.getTime())
    ? value
    : new Intl.DateTimeFormat("pt-BR", {
        dateStyle: "short",
        timeStyle: "short",
      }).format(date);
}

function dozens(numbers: number[]) {
  return numbers.map((number) => String(number).padStart(2, "0")).join(" · ");
}

export default function PainelPage() {
  const router = useRouter();
  const [user, setUser] = useState<AuthUser | null>(null);
  const [pools, setPools] = useState<Pool[]>([]);
  const [selectedPool, setSelectedPool] = useState<Pool | null>(null);
  const [draws, setDraws] = useState<DrawItem[]>([]);
  const [syncStatus, setSyncStatus] = useState<DrawSyncStatus | null>(null);
  const [bets, setBets] = useState<PoolBet[]>([]);
  const [results, setResults] = useState<PoolResult[]>([]);
  const [createForm, setCreateForm] = useState(emptyCreateForm);
  const [settingsForm, setSettingsForm] = useState(emptySettingsForm);
  const [strategyBudget, setStrategyBudget] = useState("");
  const [operationContest, setOperationContest] = useState("");
  const [searchTerm, setSearchTerm] = useState("");
  const [searchResults, setSearchResults] = useState<SearchableUser[]>([]);
  const [selectedUserId, setSelectedUserId] = useState<number | null>(null);
  const [participantRole, setParticipantRole] = useState<"manager" | "participant">(
    "participant",
  );
  const [participantShares, setParticipantShares] = useState("1");
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState<string | null>(null);
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");

  const canManageSelectedPool = useMemo(() => {
    if (!user || !selectedPool) {
      return false;
    }

    if (user.can_manage_all || selectedPool.owner_user_id === user.id) {
      return true;
    }

    return (
      selectedPool.participants?.some(
        (participant) =>
          participant.user_id === user.id && participant.role === "manager",
      ) ?? false
    );
  }, [selectedPool, user]);

  const shareValue = Number(selectedPool?.share_value || 0);
  const totalShares = selectedPool?.participant_summary?.total_shares ?? 0;
  const totalCommitted = totalShares * shareValue;
  const totalBetCost = bets.reduce((sum, bet) => sum + bet.cost, 0);
  const totalPrizes = results.reduce((sum, result) => sum + result.prize_amount, 0);
  const totalHits = results.filter((result) => Boolean(result.tier)).length;

  useEffect(() => {
    async function bootstrap() {
      try {
        const [currentUser, poolsResponse, drawsResponse] = await Promise.all([
          fetchCurrentUser(),
          fetchPools(),
          fetchDraws(),
        ]);

        setUser(currentUser);
        setPools(poolsResponse.items);
        setDraws(drawsResponse.items);
        setSyncStatus(drawsResponse.sync);

        if (poolsResponse.items[0]) {
          await loadPoolWorkspace(poolsResponse.items[0].id);
        }
      } catch {
        router.replace("/login");
        router.refresh();
      } finally {
        setLoading(false);
      }
    }

    void bootstrap();
  }, [router]);

  async function loadPoolWorkspace(poolId: number) {
    const detail = await fetchPool(poolId);
    const pool = detail.item;
    const contest = pool.target_contest ?? undefined;
    const [betsResponse, resultsResponse] = await Promise.all([
      fetchPoolBets(poolId, contest),
      fetchPoolResults(poolId, contest),
    ]);

    setSelectedPool(pool);
    setBets(betsResponse.items);
    setResults(resultsResponse.items);
    setSettingsForm({
      name: pool.name,
      totalBudget: String(pool.total_budget ?? ""),
      shareValue: String(pool.share_value ?? ""),
      targetContest: pool.target_contest ? String(pool.target_contest) : "",
      status: pool.status,
    });
    setStrategyBudget(String(pool.total_budget ?? ""));
    setOperationContest(pool.target_contest ? String(pool.target_contest) : "");
    setPools((current) =>
      current.map((item) => (item.id === pool.id ? pool : item)),
    );
  }

  async function refreshDraws() {
    const response = await fetchDraws();
    setDraws(response.items);
    setSyncStatus(response.sync);
  }

  async function withBusy<T>(key: string, work: () => Promise<T>) {
    setBusy(key);
    setError("");
    setMessage("");

    try {
      return await work();
    } catch (caughtError) {
      setError(
        caughtError instanceof Error
          ? caughtError.message
          : "Não foi possível concluir a operação.",
      );
      return undefined;
    } finally {
      setBusy(null);
    }
  }

  async function handleSelectPool(poolId: number) {
    setLoading(true);

    try {
      await loadPoolWorkspace(poolId);
    } finally {
      setLoading(false);
    }
  }

  async function handleCreatePool(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    await withBusy("create-pool", async () => {
      const created = await createPool({
        name: createForm.name,
        total_budget: Number(createForm.totalBudget || 0),
        share_value: Number(createForm.shareValue || 0),
        target_contest: createForm.targetContest
          ? Number(createForm.targetContest)
          : null,
      });

      setCreateForm(emptyCreateForm);
      setMessage(`Bolão "${created.name}" criado com sucesso.`);
      const poolsResponse = await fetchPools();
      setPools(poolsResponse.items);
      await loadPoolWorkspace(created.id);
    });
  }

  async function handleSaveSettings(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (!selectedPool) {
      return;
    }

    await withBusy("save-settings", async () => {
      const updated = await updatePool(selectedPool.id, {
        name: settingsForm.name,
        total_budget: Number(settingsForm.totalBudget || 0),
        share_value: Number(settingsForm.shareValue || 0),
        target_contest: settingsForm.targetContest
          ? Number(settingsForm.targetContest)
          : null,
        status: settingsForm.status,
      });

      setMessage("Configurações do bolão atualizadas.");
      await loadPoolWorkspace(updated.id);
    });
  }

  async function handleCalculateStrategy() {
    if (!selectedPool) {
      return;
    }

    await withBusy("strategy", async () => {
      const response = await calculatePoolStrategy(selectedPool.id, {
        budget: Number(strategyBudget || selectedPool.total_budget || 0),
        persist: true,
      });

      if (response.item) {
        await loadPoolWorkspace(response.item.id);
      }

      setMessage(
        `Estratégia recalculada com cobertura estimada de ${response.strategy.coverage} combinações.`,
      );
    });
  }

  async function handleGenerateBets() {
    if (!selectedPool) {
      return;
    }

    await withBusy("generate-bets", async () => {
      const response = await generatePoolBets(selectedPool.id, {
        contest_number: operationContest ? Number(operationContest) : null,
        strategy: selectedPool.strategy,
        persist: true,
      });

      await loadPoolWorkspace(selectedPool.id);
      setMessage(
        `${response.summary.total_generated} jogo(s) gerado(s) para o concurso ${
          response.summary.contest_number ?? "definido"
        }.`,
      );
    });
  }

  async function handleSyncDraws() {
    await withBusy("sync-draws", async () => {
      const response = await syncDraws();
      await refreshDraws();
      setMessage(
        `Sincronização concluída com status "${response.status}" e ${response.imported} concurso(s) importado(s).`,
      );
    });
  }

  async function handleCheckResults() {
    if (!selectedPool) {
      return;
    }

    await withBusy("check-results", async () => {
      const response = await checkPoolResults(selectedPool.id, {
        contest_number: operationContest ? Number(operationContest) : null,
      });

      setResults(response.items);
      setMessage(
        `Conferência concluída para o concurso ${response.draw.contest_number}. ${response.summary.total_hits} faixa(s) premiada(s) detectada(s).`,
      );
    });
  }

  async function handleSearchUsers(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (searchTerm.trim().length < 2) {
      setError("Digite pelo menos 2 caracteres para buscar usuários.");
      return;
    }

    await withBusy("search-users", async () => {
      const response = await searchUsers(searchTerm.trim());
      setSearchResults(response.items);
      setSelectedUserId(response.items[0]?.id ?? null);

      if (response.items.length === 0) {
        setMessage("Nenhum usuário foi encontrado para esse filtro.");
      }
    });
  }

  async function handleAddParticipant(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (!selectedPool || !selectedUserId) {
      return;
    }

    await withBusy("save-participant", async () => {
      const response = await addParticipantToPool(selectedPool.id, {
        user_id: selectedUserId,
        shares: Number(participantShares || 1),
        role: participantRole,
      });

      setSelectedPool((current) =>
        current
          ? {
              ...current,
              participants: response.items,
              participant_summary: response.summary,
            }
          : current,
      );
      setParticipantShares("1");
      setParticipantRole("participant");
      setMessage("Participante salvo com sucesso.");
    });
  }

  async function handleLogout() {
    await logoutFromFrontend();
    router.replace("/login");
    router.refresh();
  }

  if (loading) {
    return <main className={styles.state}>Carregando painel...</main>;
  }

  if (!user) {
    return (
      <main className={styles.state}>
        <div className={styles.emptyCard}>
          <h1>Você ainda não está autenticado.</h1>
          <a className={styles.primaryLink} href="/login">
            Ir para o login
          </a>
        </div>
      </main>
    );
  }

  return (
    <main className={styles.page}>
      <section className={styles.hero}>
        <div>
          <span className={styles.eyebrow}>Painel autenticado</span>
          <h1>Bolão da Fortuna em operação.</h1>
          <p>
            O painel agora separa gestão do bolão, estratégia e geração de
            jogos, concursos sincronizados, resultados e cotas dos participantes.
          </p>
        </div>
        <aside className={styles.userCard}>
          <strong>{user.name}</strong>
          <span>{user.email}</span>
          <span>
            Perfil: {user.can_manage_all ? "gestão global" : "participante"}
          </span>
          <button type="button" onClick={handleLogout}>
            Sair
          </button>
        </aside>
      </section>

      {error ? <div className={styles.error}>{error}</div> : null}
      {message ? <div className={styles.success}>{message}</div> : null}

      <section className={styles.layout}>
        <aside className={styles.sidebar}>
          <div className={styles.sectionCard}>
            <h2>Seus bolões</h2>
            <div className={styles.poolList}>
              {pools.map((pool) => (
                <button
                  key={pool.id}
                  type="button"
                  className={
                    selectedPool?.id === pool.id
                      ? styles.poolItemActive
                      : styles.poolItem
                  }
                  onClick={() => void handleSelectPool(pool.id)}
                >
                  <strong>{pool.name}</strong>
                  <span>Status: {pool.status}</span>
                  <span>Concurso alvo: {pool.target_contest ?? "a definir"}</span>
                </button>
              ))}
              {pools.length === 0 ? (
                <div className={styles.placeholder}>
                  Nenhum bolão visível para este usuário ainda.
                </div>
              ) : null}
            </div>
          </div>

          <div className={styles.sectionCard}>
            <h2>Sincronização CAIXA</h2>
            <p>Status atual: {syncStatus?.status ?? "indisponível"}</p>
            <p>Último sucesso: {dateTime(syncStatus?.last_success)}</p>
            {syncStatus?.last_error ? <p>Erro: {syncStatus.last_error}</p> : null}
            <button
              type="button"
              disabled={busy === "sync-draws"}
              onClick={() => void handleSyncDraws()}
            >
              {busy === "sync-draws" ? "Sincronizando..." : "Sincronizar agora"}
            </button>
          </div>

          {user.can_manage_all ? (
            <form className={styles.sectionCard} onSubmit={handleCreatePool}>
              <h2>Criar bolão</h2>
              <label>
                Nome
                <input
                  value={createForm.name}
                  onChange={(event) =>
                    setCreateForm((current) => ({
                      ...current,
                      name: event.target.value,
                    }))
                  }
                  required
                />
              </label>
              <label>
                Orçamento total
                <input
                  type="number"
                  min="0"
                  step="0.01"
                  value={createForm.totalBudget}
                  onChange={(event) =>
                    setCreateForm((current) => ({
                      ...current,
                      totalBudget: event.target.value,
                    }))
                  }
                />
              </label>
              <label>
                Valor da cota
                <input
                  type="number"
                  min="0"
                  step="0.01"
                  value={createForm.shareValue}
                  onChange={(event) =>
                    setCreateForm((current) => ({
                      ...current,
                      shareValue: event.target.value,
                    }))
                  }
                />
              </label>
              <label>
                Concurso alvo
                <input
                  type="number"
                  min="0"
                  value={createForm.targetContest}
                  onChange={(event) =>
                    setCreateForm((current) => ({
                      ...current,
                      targetContest: event.target.value,
                    }))
                  }
                />
              </label>
              <button type="submit" disabled={busy === "create-pool"}>
                {busy === "create-pool" ? "Salvando..." : "Criar bolão"}
              </button>
            </form>
          ) : null}
        </aside>

        <section className={styles.content}>
          {!selectedPool ? (
            <div className={styles.emptyCard}>
              <h2>Nenhum bolão selecionado.</h2>
              <p>Selecione um bolão para abrir a operação.</p>
            </div>
          ) : (
            <>
              <article className={styles.sectionCard}>
                <div className={styles.sectionHeader}>
                  <div>
                    <span className={styles.sectionEyebrow}>Visão geral</span>
                    <h2>{selectedPool.name}</h2>
                  </div>
                  <span className={styles.badge}>{selectedPool.status}</span>
                </div>

                <div className={styles.metrics}>
                  <div>
                    <span>Responsável</span>
                    <strong>{selectedPool.owner?.name ?? "Não definido"}</strong>
                  </div>
                  <div>
                    <span>Orçamento</span>
                    <strong>{currency(selectedPool.total_budget)}</strong>
                  </div>
                  <div>
                    <span>Total de cotas</span>
                    <strong>{totalShares}</strong>
                  </div>
                  <div>
                    <span>Capital comprometido</span>
                    <strong>{currency(totalCommitted)}</strong>
                  </div>
                </div>

                {canManageSelectedPool ? (
                  <form className={styles.formGrid} onSubmit={handleSaveSettings}>
                    <label>
                      Nome
                      <input
                        value={settingsForm.name}
                        onChange={(event) =>
                          setSettingsForm((current) => ({
                            ...current,
                            name: event.target.value,
                          }))
                        }
                      />
                    </label>
                    <label>
                      Orçamento total
                      <input
                        type="number"
                        min="0"
                        step="0.01"
                        value={settingsForm.totalBudget}
                        onChange={(event) =>
                          setSettingsForm((current) => ({
                            ...current,
                            totalBudget: event.target.value,
                          }))
                        }
                      />
                    </label>
                    <label>
                      Valor da cota
                      <input
                        type="number"
                        min="0"
                        step="0.01"
                        value={settingsForm.shareValue}
                        onChange={(event) =>
                          setSettingsForm((current) => ({
                            ...current,
                            shareValue: event.target.value,
                          }))
                        }
                      />
                    </label>
                    <label>
                      Concurso alvo
                      <input
                        type="number"
                        min="0"
                        value={settingsForm.targetContest}
                        onChange={(event) =>
                          setSettingsForm((current) => ({
                            ...current,
                            targetContest: event.target.value,
                          }))
                        }
                      />
                    </label>
                    <label>
                      Status
                      <select
                        value={settingsForm.status}
                        onChange={(event) =>
                          setSettingsForm((current) => ({
                            ...current,
                            status: event.target.value as "planning" | "active" | "finished",
                          }))
                        }
                      >
                        <option value="planning">Planejamento</option>
                        <option value="active">Ativo</option>
                        <option value="finished">Finalizado</option>
                      </select>
                    </label>
                    <button type="submit" disabled={busy === "save-settings"}>
                      {busy === "save-settings" ? "Salvando..." : "Salvar ajustes"}
                    </button>
                  </form>
                ) : null}
              </article>

              <article className={styles.sectionCard}>
                <div className={styles.sectionHeader}>
                  <div>
                    <span className={styles.sectionEyebrow}>Estratégia e jogos</span>
                    <h2>Motor de geração</h2>
                  </div>
                </div>

                <div className={styles.toolbar}>
                  <label>
                    Orçamento
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      value={strategyBudget}
                      onChange={(event) => setStrategyBudget(event.target.value)}
                    />
                  </label>
                  <label>
                    Concurso
                    <input
                      type="number"
                      min="0"
                      value={operationContest}
                      onChange={(event) => setOperationContest(event.target.value)}
                    />
                  </label>
                  {canManageSelectedPool ? (
                    <>
                      <button
                        type="button"
                        disabled={busy === "strategy"}
                        onClick={() => void handleCalculateStrategy()}
                      >
                        {busy === "strategy" ? "Calculando..." : "Calcular estratégia"}
                      </button>
                      <button
                        type="button"
                        disabled={busy === "generate-bets" || selectedPool.strategy.length === 0}
                        onClick={() => void handleGenerateBets()}
                      >
                        {busy === "generate-bets" ? "Gerando..." : "Gerar jogos"}
                      </button>
                    </>
                  ) : null}
                </div>

                <div className={styles.dualGrid}>
                  <div className={styles.subSection}>
                    <h3>Estratégia atual</h3>
                    {selectedPool.strategy.length > 0 ? (
                      <div className={styles.dataList}>
                        {selectedPool.strategy.map((entry) => (
                          <div
                            key={`${entry.type}-${entry.quantity}`}
                            className={styles.dataRow}
                          >
                            <div>
                              <strong>
                                {entry.quantity} jogo(s) de {entry.type} dezenas
                              </strong>
                              <span>Custo estimado: {currency(entry.cost)}</span>
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <div className={styles.placeholder}>
                        Nenhuma estratégia salva ainda.
                      </div>
                    )}
                  </div>

                  <div className={styles.subSection}>
                    <h3>Jogos registrados</h3>
                    <p>
                      {bets.length} jogo(s) salvos · custo acumulado {currency(totalBetCost)}
                    </p>
                    {bets.length > 0 ? (
                      <div className={styles.dataList}>
                        {bets.slice(0, 12).map((bet) => (
                          <div key={bet.id} className={styles.dataRow}>
                            <div>
                              <strong>{dozens(bet.numbers)}</strong>
                              <span>
                                {bet.type} dezenas · concurso {bet.contest_number ?? "n/d"}
                              </span>
                            </div>
                            <div className={styles.rowMeta}>
                              <strong>{currency(bet.cost)}</strong>
                              <span>{dateTime(bet.created_at)}</span>
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <div className={styles.placeholder}>
                        Ainda não existem jogos gerados para este bolão.
                      </div>
                    )}
                  </div>
                </div>
              </article>

              <article className={styles.sectionCard}>
                <div className={styles.sectionHeader}>
                  <div>
                    <span className={styles.sectionEyebrow}>Concursos e resultados</span>
                    <h2>Sincronização e conferência</h2>
                  </div>
                </div>

                <div className={styles.toolbar}>
                  <label>
                    Concurso para conferência
                    <input
                      type="number"
                      min="0"
                      value={operationContest}
                      onChange={(event) => setOperationContest(event.target.value)}
                    />
                  </label>
                  {canManageSelectedPool ? (
                    <button
                      type="button"
                      disabled={busy === "check-results"}
                      onClick={() => void handleCheckResults()}
                    >
                      {busy === "check-results" ? "Conferindo..." : "Conferir resultados"}
                    </button>
                  ) : null}
                </div>

                <div className={styles.dualGrid}>
                  <div className={styles.subSection}>
                    <h3>Últimos concursos sincronizados</h3>
                    {draws.length > 0 ? (
                      <div className={styles.dataList}>
                        {draws.map((draw) => (
                          <div key={draw.id} className={styles.dataRow}>
                            <div>
                              <strong>Concurso {draw.contest_number}</strong>
                              <span>{dozens(draw.drawn_numbers)}</span>
                            </div>
                            <div className={styles.rowMeta}>
                              <strong>{draw.accumulated ? "Acumulado" : "Com prêmio"}</strong>
                              <span>{dateTime(draw.draw_date)}</span>
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <div className={styles.placeholder}>
                        Ainda não há concursos sincronizados localmente.
                      </div>
                    )}
                  </div>

                  <div className={styles.subSection}>
                    <h3>Resultados do bolão</h3>
                    <p>
                      {results.length} conferência(s) · {totalHits} faixa(s) premiada(s) ·{" "}
                      {currency(totalPrizes)} em prêmios rastreados
                    </p>
                    {results.length > 0 ? (
                      <div className={styles.dataList}>
                        {results.slice(0, 12).map((result) => (
                          <div key={result.id} className={styles.dataRow}>
                            <div>
                              <strong>{dozens(result.numbers)}</strong>
                              <span>
                                {result.matches} acerto(s) · {result.tier ?? "sem premiação"}
                              </span>
                            </div>
                            <div className={styles.rowMeta}>
                              <strong>Concurso {result.draw_contest_number ?? "n/d"}</strong>
                              <span>{currency(result.prize_amount)}</span>
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <div className={styles.placeholder}>
                        Ainda não há resultados conferidos para este bolão.
                      </div>
                    )}
                  </div>
                </div>
              </article>

              <article className={styles.sectionCard}>
                <div className={styles.sectionHeader}>
                  <div>
                    <span className={styles.sectionEyebrow}>Participantes e cotas</span>
                    <h2>Composição financeira</h2>
                  </div>
                </div>

                <div className={styles.dualGrid}>
                  <div className={styles.subSection}>
                    <h3>Participantes atuais</h3>
                    {selectedPool.participants?.length ? (
                      <div className={styles.dataList}>
                        {selectedPool.participants.map((participant) => (
                          <div key={participant.id} className={styles.dataRow}>
                            <div>
                              <strong>
                                {participant.user?.name ?? `Usuário #${participant.user_id}`}
                              </strong>
                              <span>
                                {participant.role} · {participant.shares} cota(s) ·{" "}
                                {totalShares > 0
                                  ? ((participant.shares / totalShares) * 100).toFixed(1)
                                  : "0.0"}
                                %
                              </span>
                            </div>
                            <div className={styles.rowMeta}>
                              <strong>{currency(participant.shares * shareValue)}</strong>
                              <span>{participant.user?.email ?? "Sem e-mail"}</span>
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <div className={styles.placeholder}>
                        Ainda não há participantes vinculados a este bolão.
                      </div>
                    )}
                  </div>

                  {canManageSelectedPool ? (
                    <div className={styles.subSection}>
                      <h3>Adicionar ou ajustar participante</h3>
                      <form className={styles.searchForm} onSubmit={handleSearchUsers}>
                        <input
                          type="text"
                          placeholder="Buscar por nome, e-mail ou usuário"
                          value={searchTerm}
                          onChange={(event) => setSearchTerm(event.target.value)}
                        />
                        <button type="submit" disabled={busy === "search-users"}>
                          {busy === "search-users" ? "Buscando..." : "Buscar usuários"}
                        </button>
                      </form>

                      {searchResults.length > 0 ? (
                        <form className={styles.participantForm} onSubmit={handleAddParticipant}>
                          <label>
                            Usuário
                            <select
                              value={selectedUserId ?? ""}
                              onChange={(event) => setSelectedUserId(Number(event.target.value))}
                            >
                              {searchResults.map((result) => (
                                <option key={result.id} value={result.id}>
                                  {result.name} - {result.email}
                                </option>
                              ))}
                            </select>
                          </label>
                          <label>
                            Papel no bolão
                            <select
                              value={participantRole}
                              onChange={(event) =>
                                setParticipantRole(event.target.value as "manager" | "participant")
                              }
                            >
                              <option value="participant">Participante</option>
                              <option value="manager">Manager do bolão</option>
                            </select>
                          </label>
                          <label>
                            Cotas
                            <input
                              type="number"
                              min="1"
                              value={participantShares}
                              onChange={(event) => setParticipantShares(event.target.value)}
                            />
                          </label>
                          <button type="submit" disabled={busy === "save-participant" || !selectedUserId}>
                            {busy === "save-participant" ? "Salvando..." : "Salvar participante"}
                          </button>
                        </form>
                      ) : (
                        <div className={styles.placeholder}>
                          Busque um usuário do WordPress para vinculá-lo ao bolão.
                        </div>
                      )}
                    </div>
                  ) : null}
                </div>
              </article>
            </>
          )}
        </section>
      </section>
    </main>
  );
}
