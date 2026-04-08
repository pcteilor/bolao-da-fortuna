"use client";

import { FormEvent, useState } from "react";
import { useRouter } from "next/navigation";
import { fetchCurrentUser, loginWithWordPress } from "@/lib/auth";
import styles from "./page.module.css";

export default function LoginPage() {
  const router = useRouter();
  const [login, setLogin] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [pending, setPending] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setPending(true);
    setError("");
    setSuccess("");

    try {
      await loginWithWordPress(login, password);
      const user = await fetchCurrentUser();
      const nextPath =
        new URLSearchParams(window.location.search).get("next") || "/painel";

      setSuccess(
        `Sessão iniciada para ${user.name}. Perfil: ${user.can_manage ? "gestão" : "participante"}.`,
      );
      router.replace(nextPath);
      router.refresh();
    } catch (submissionError) {
      setError(
        submissionError instanceof Error
          ? submissionError.message
          : "Falha ao autenticar.",
      );
    } finally {
      setPending(false);
    }
  }

  return (
    <main className={styles.page}>
      <section className={styles.card}>
        <span className={styles.eyebrow}>Acesso</span>
        <h1>Entrar com usuários do WordPress.</h1>
        <p>
          Este fluxo usa JWT emitido pelo plugin do Bolão da Fortuna, mas o
          navegador conversa apenas com rotas internas do Next.js. O token fica
          em cookie HTTP-only.
        </p>

        <form className={styles.form} onSubmit={handleSubmit}>
          <div className={styles.field}>
            <label htmlFor="login">E-mail ou usuário</label>
            <input
              id="login"
              type="text"
              value={login}
              onChange={(event) => setLogin(event.target.value)}
              autoComplete="username"
              required
            />
          </div>

          <div className={styles.field}>
            <label htmlFor="password">Senha</label>
            <input
              id="password"
              type="password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              autoComplete="current-password"
              required
            />
          </div>

          <button className={styles.submit} type="submit" disabled={pending}>
            {pending ? "Entrando..." : "Entrar"}
          </button>
        </form>

        {error ? <div className={styles.error}>{error}</div> : null}
        {success ? <div className={styles.success}>{success}</div> : null}
      </section>
    </main>
  );
}
