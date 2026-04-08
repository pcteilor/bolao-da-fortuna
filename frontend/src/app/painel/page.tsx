"use client";

import { FormEvent, useEffect, useMemo, useState } from "react";
import {
  fetchCurrentUser,
  logoutFromFrontend,
  type AuthUser,
} from "@/lib/auth";
import {
  addParticipantToPool,
  createPool,
  fetchPool,
  fetchPools,
  searchUsers,
  type Pool,
  type PoolParticipant,
  type SearchableUser,
} from "@/lib/pools";
import styles from "./page.module.css";

type CreatePoolForm = {
  name: string;
  totalBudget: string;
  shareValue: string;
  targetContest: string;
};

const initialForm: CreatePoolForm = {
  name: "",
  totalBudget: "",
  shareValue: "",
  targetContest: "",
};

export default function PainelPage() {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [pools, setPools] = useState<Pool[]>([]);
  const [selectedPool, setSelectedPool] = useState<Pool | null>(null);
  const [createForm, setCreateForm] = useState<CreatePoolForm>(initialForm);
  const [searchTerm, setSearchTerm] = useState("");
  const [searchResults, setSearchResults] = useState<SearchableUser[]>([]);
  const [selectedUserId, setSelectedUserId] = useState<number | null>(null);
  const [participantRole, setParticipantRole] = useState<"manager" | "participant">(
    "participant",
  );
  const [participantShares, setParticipantShares] = useState("1");
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    async function bootstrap() {
      try {
        const currentUser = await fetchCurrentUser();
        const poolsResponse = await fetchPools();

        setUser(currentUser);
        setPools(poolsResponse.items);

        if (poolsResponse.items.length > 0) {
          const detail = await fetchPool(poolsResponse.items[0].id);
          setSelectedPool(detail.item);
        }
      } catch (bootstrapError) {
        setError(
          bootstrapError instanceof Error
            ? bootstrapError.message
            : "Sua sessão expirou.",
        );
      } finally {
        setLoading(false);
      }
    }

    void bootstrap();
  }, []);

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

  async function reloadPools(activePoolId?: number) {
    const poolsResponse = await fetchPools();
    setPools(poolsResponse.items);

    const nextPoolId = activePoolId ?? selectedPool?.id ?? poolsResponse.items[0]?.id;

    if (nextPoolId) {
      const detail = await fetchPool(nextPoolId);
      setSelectedPool(detail.item);
    } else {
      setSelectedPool(null);
    }
  }

  async function handleCreatePool(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    setSubmitting(true);
    setError("");
    setMessage("");

    try {
      const created = await createPool({
        name: createForm.name,
        total_budget: Number(createForm.totalBudget || 0),
        share_value: Number(createForm.shareValue || 0),
        target_contest: createForm.targetContest
          ? Number(createForm.targetContest)
          : null,
      });

      setCreateForm(initialForm);
      setMessage(`Bolão "${created.name}" criado com sucesso.`);
      await reloadPools(created.id);
    } catch (submissionError) {
      setError(
        submissionError instanceof Error
          ? submissionError.message
          : "Não foi possível criar o bolão.",
      );
    } finally {
      setSubmitting(false);
    }
  }

  async function handleSelectPool(poolId: number) {
    setLoading(true);
    setError("");

    try {
      const detail = await fetchPool(poolId);
      setSelectedPool(detail.item);
    } catch (selectionError) {
      setError(
        selectionError instanceof Error
          ? selectionError.message
          : "Não foi possível abrir o bolão.",
      );
    } finally {
      setLoading(false);
    }
  }

  async function handleUserSearch(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (searchTerm.trim().length < 2) {
      return;
    }

    setSubmitting(true);
    setError("");

    try {
      const response = await searchUsers(searchTerm.trim());
      setSearchResults(response.items);
      setSelectedUserId(response.items[0]?.id ?? null);
    } catch (searchError) {
      setError(
        searchError instanceof Error
          ? searchError.message
          : "Não foi possível buscar usuários.",
      );
    } finally {
      setSubmitting(false);
    }
  }

  async function handleAddParticipant(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (!selectedPool || !selectedUserId) {
      return;
    }

    setSubmitting(true);
    setError("");
    setMessage("");

    try {
      const response = await addParticipantToPool(selectedPool.id, {
        user_id: selectedUserId,
        shares: Number(participantShares || 1),
        role: participantRole,
      });

      setSelectedPool({
        ...selectedPool,
        participants: response.items,
      });
      setMessage("Participante atualizado com sucesso.");
      setParticipantRole("participant");
      setParticipantShares("1");
    } catch (participantError) {
      setError(
        participantError instanceof Error
          ? participantError.message
          : "Não foi possível salvar o participante.",
      );
    } finally {
      setSubmitting(false);
    }
  }

  async function handleLogout() {
    await logoutFromFrontend();
    setUser(null);
    setPools([]);
    setSelectedPool(null);
    setSearchResults([]);
    setMessage("");
    setError("");
  }

  if (loading) {
    return <main className={styles.state}>Carregando painel...</main>;
  }

  if (!user) {
    return (
      <main className={styles.state}>
        <div className={styles.emptyCard}>
          <h1>Você ainda não está autenticado.</h1>
          <p>
            Entre com um usuário do WordPress para acessar os bolões, consultar
            concursos e operar a gestão do sistema.
          </p>
          <a className={styles.primaryLink} href="/login">
            Ir para o login.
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
            Sessão conectada com WordPress via JWT. O backend continua sendo a
            fonte de verdade para permissão, persistência e auditoria.
          </p>
        </div>
        <aside className={styles.userCard}>
          <strong>{user.name}</strong>
          <span>{user.email}</span>
          <span>
            Perfil: {user.can_manage_all ? "gestão global" : "participante"}
          </span>
          <button type="button" onClick={handleLogout}>
            Sair.
          </button>
        </aside>
      </section>

      {error ? <div className={styles.error}>{error}</div> : null}
      {message ? <div className={styles.success}>{message}</div> : null}

      <section className={styles.layout}>
        <aside className={styles.sidebar}>
          <div className={styles.sectionCard}>
            <h2>Seus bolões</h2>
            <p>{pools.length} bolão(ões) disponíveis para este usuário.</p>
            <div className={styles.poolList}>
              {pools.map((pool) => (
                <button
                  key={pool.id}
                  type="button"
                  className={
                    selectedPool?.id === pool.id ? styles.poolItemActive : styles.poolItem
                  }
                  onClick={() => void handleSelectPool(pool.id)}
                >
                  <strong>{pool.name}</strong>
                  <span>Status: {pool.status}</span>
                </button>
              ))}
              {pools.length === 0 ? (
                <div className={styles.placeholder}>
                  Nenhum bolão visível para este usuário ainda.
                </div>
              ) : null}
            </div>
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
              <button type="submit" disabled={submitting}>
                {submitting ? "Salvando..." : "Criar bolão."}
              </button>
            </form>
          ) : null}
        </aside>

        <section className={styles.content}>
          {selectedPool ? (
            <>
              <article className={styles.sectionCard}>
                <div className={styles.sectionHeader}>
                  <div>
                    <span className={styles.sectionEyebrow}>Bolão ativo</span>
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
                    <strong>R$ {selectedPool.total_budget}</strong>
                  </div>
                  <div>
                    <span>Cota</span>
                    <strong>R$ {selectedPool.share_value}</strong>
                  </div>
                  <div>
                    <span>Concurso alvo</span>
                    <strong>{selectedPool.target_contest ?? "A definir."}</strong>
                  </div>
                </div>
              </article>

              <article className={styles.sectionCard}>
                <div className={styles.sectionHeader}>
                  <div>
                    <span className={styles.sectionEyebrow}>Participantes</span>
                    <h2>Composicao do bolao</h2>
                  </div>
                  <span>{selectedPool.participants?.length ?? 0} pessoas</span>
                </div>

                <div className={styles.participantList}>
                  {selectedPool.participants?.map((participant: PoolParticipant) => (
                    <div key={participant.id} className={styles.participantRow}>
                      <div>
                        <strong>{participant.user?.name ?? `Usuário #${participant.user_id}`}</strong>
                        <span>{participant.user?.email ?? "Sem e-mail disponível."}</span>
                      </div>
                      <div>
                        <strong>{participant.role}</strong>
                        <span>{participant.shares} cota(s)</span>
                      </div>
                    </div>
                  ))}
                </div>
              </article>

              {canManageSelectedPool ? (
                <article className={styles.sectionCard}>
                  <div className={styles.sectionHeader}>
                    <div>
                      <span className={styles.sectionEyebrow}>Gestão do bolão</span>
                      <h2>Adicionar participante</h2>
                    </div>
                  </div>

                  <form className={styles.searchForm} onSubmit={handleUserSearch}>
                    <input
                      type="text"
                      placeholder="Buscar por nome, e-mail ou usuário"
                      value={searchTerm}
                      onChange={(event) => setSearchTerm(event.target.value)}
                    />
                    <button type="submit" disabled={submitting}>
                      Buscar usuários.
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
                            setParticipantRole(
                              event.target.value as "manager" | "participant",
                            )
                          }
                        >
                          <option value="participant">Participante</option>
                          <option value="manager">Manager do bolao</option>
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

                      <button type="submit" disabled={submitting || !selectedUserId}>
                        Salvar participante.
                      </button>
                    </form>
                  ) : (
                    <div className={styles.placeholder}>
                      Busque um usuário do WordPress para vincular ao bolão.
                    </div>
                  )}
                </article>
              ) : null}
            </>
          ) : (
            <div className={styles.emptyCard}>
              <h2>Nenhum bolão selecionado.</h2>
              <p>
                Assim que houver um bolão disponível para este usuário, os
                detalhes vão aparecer aqui.
              </p>
            </div>
          )}
        </section>
      </section>
    </main>
  );
}
