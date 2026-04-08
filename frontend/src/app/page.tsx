import { siteConfig, systemModules } from "@/lib/site-config";
import styles from "./page.module.css";

export default function Home() {
  return (
    <div className={styles.shell}>
      <main className={styles.main}>
        <section className={styles.hero}>
          <div className={styles.heroCopy}>
            <span className={styles.eyebrow}>Workspace Headless</span>
            <h1>Bolão da Fortuna com operação previsível entre WordPress e Next.js.</h1>
            <p>
              Este frontend foi preparado para ser a camada de gestão do sistema,
              enquanto o plugin no WordPress centraliza regras, persistência,
              sincronização de concursos e auditoria dos resultados.
            </p>
          </div>
          <div className={styles.panel}>
            <p className={styles.panelLabel}>API Base</p>
            <strong>{siteConfig.apiBaseUrl}</strong>
            <p className={styles.panelLabel}>WordPress local</p>
            <strong>{siteConfig.wordpressUrl}</strong>
          </div>
        </section>

        <section className={styles.grid}>
          {systemModules.map((module) => (
            <article key={module.title} className={styles.card}>
              <h2>{module.title}</h2>
              <p>{module.description}</p>
            </article>
          ))}
        </section>

        <section className={styles.ctas}>
          <a className={styles.primary} href="/painel">
            Abrir painel autenticado.
          </a>
          <a className={styles.secondary} href="/login">
            Entrar com WordPress.
          </a>
          <a
            className={styles.secondary}
            href={`${siteConfig.apiBaseUrl}/health`}
          >
            Ver healthcheck da API.
          </a>
          <a
            className={styles.secondary}
            href={siteConfig.wordpressUrl}
          >
            Abrir WordPress local.
          </a>
        </section>
      </main>
    </div>
  );
}
