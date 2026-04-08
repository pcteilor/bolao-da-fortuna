import { NextResponse } from "next/server";
import {
  SESSION_COOKIE_NAME,
  wordpressFetch,
} from "@/lib/server/wordpress";

export async function POST(request: Request) {
  const body = (await request.json().catch(() => null)) as
    | { login?: string; password?: string }
    | null;

  const response = await wordpressFetch("/wp-json/bolao-da-fortuna/v1/auth/login", {
    method: "POST",
    body: JSON.stringify({
      login: body?.login ?? "",
      password: body?.password ?? "",
    }),
  });

  const payload = (await response.json().catch(() => null)) as
    | {
        token?: string;
        expires_at?: number;
        user?: unknown;
        message?: string;
      }
    | null;

  if (!response.ok || !payload?.token || !payload.expires_at) {
    return NextResponse.json(
      {
        message: payload?.message ?? "Não foi possível autenticar.",
      },
      { status: response.status || 500 },
    );
  }

  const nextResponse = NextResponse.json({
    user: payload.user ?? null,
    expires_at: payload.expires_at,
  });

  nextResponse.cookies.set({
    name: SESSION_COOKIE_NAME,
    value: payload.token,
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    expires: new Date(payload.expires_at * 1000),
  });

  return nextResponse;
}
