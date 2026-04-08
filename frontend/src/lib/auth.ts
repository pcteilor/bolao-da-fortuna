export type AuthUser = {
  id: number;
  name: string;
  email: string;
  roles: string[];
  access_level: "manager" | "participant";
  can_manage: boolean;
  can_manage_all: boolean;
};

export type LoginResponse = {
  expires_at: number;
  user: AuthUser;
};

export async function loginWithWordPress(
  login: string,
  password: string,
): Promise<LoginResponse> {
  const response = await fetch("/api/auth/login", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({ login, password }),
  });

  if (!response.ok) {
    const body = (await response.json().catch(() => null)) as
      | { message?: string }
      | null;

    throw new Error(body?.message ?? "Não foi possível autenticar.");
  }

  return (await response.json()) as LoginResponse;
}

export async function fetchCurrentUser(): Promise<AuthUser> {
  const response = await fetch("/api/auth/me", {
    cache: "no-store",
  });

  if (!response.ok) {
    throw new Error("Sua sessão não pôde ser validada.");
  }

  const body = (await response.json()) as { user: AuthUser };

  return body.user;
}

export async function logoutFromFrontend() {
  await fetch("/api/auth/logout", {
    method: "POST",
  });
}
