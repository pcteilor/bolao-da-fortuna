const wpBaseUrl =
  process.env.WORDPRESS_INTERNAL_URL ??
  process.env.NEXT_PUBLIC_WORDPRESS_URL ??
  "https://bolaodafortuna.local";

const isLocalWordPress =
  process.env.NODE_ENV !== "production" &&
  (() => {
    try {
      return new URL(wpBaseUrl).hostname.endsWith(".local");
    } catch {
      return false;
    }
  })();

if (isLocalWordPress) {
  process.env.NODE_TLS_REJECT_UNAUTHORIZED = "0";
}

type WordPressRequestInit = RequestInit & {
  token?: string | null;
};

export const SESSION_COOKIE_NAME = "bolao_da_fortuna_session";

export function getWordPressBaseUrl() {
  return wpBaseUrl.replace(/\/$/, "");
}

export async function wordpressFetch(
  path: string,
  init: WordPressRequestInit = {},
) {
  const headers = new Headers(init.headers);

  if (!headers.has("Content-Type") && init.body) {
    headers.set("Content-Type", "application/json");
  }

  if (init.token) {
    headers.set("Authorization", `Bearer ${init.token}`);
  }

  return fetch(`${getWordPressBaseUrl()}${path}`, {
    ...init,
    headers,
    cache: "no-store",
  });
}
