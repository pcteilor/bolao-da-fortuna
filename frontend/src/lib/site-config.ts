const wordpressUrl =
  process.env.NEXT_PUBLIC_WORDPRESS_URL ?? "https://bolaodafortuna.local";

const apiNamespace =
  process.env.NEXT_PUBLIC_API_NAMESPACE ?? "/wp-json/bolao-da-fortuna/v1";

export const siteConfig = {
  name: process.env.NEXT_PUBLIC_SITE_NAME ?? "Bolão da Fortuna",
  wordpressUrl: wordpressUrl.replace(/\/$/, ""),
  apiBaseUrl: `${wordpressUrl.replace(/\/$/, "")}${apiNamespace}`,
};

export const systemModules = [
  {
    title: "Gestao de Boloes",
    description:
      "Cadastro de bolão, participantes, cotas e status financeiro com trilha auditável.",
  },
  {
    title: "Motor de Estratégia",
    description:
      "Cálculo de distribuição de apostas por orçamento e cobertura equivalente.",
  },
  {
    title: "Resultados oficiais",
    description:
      "Sincronização dos concursos, persistência local e conferência automática.",
  },
];
