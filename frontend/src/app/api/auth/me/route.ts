import { cookies } from "next/headers";
import { NextResponse } from "next/server";
import {
  SESSION_COOKIE_NAME,
  wordpressFetch,
} from "@/lib/server/wordpress";

export async function GET() {
  const cookieStore = await cookies();
  const token = cookieStore.get(SESSION_COOKIE_NAME)?.value;

  if (!token) {
    return NextResponse.json(
      { message: "Sessão não encontrada." },
      { status: 401 },
    );
  }

  const response = await wordpressFetch("/wp-json/bolao-da-fortuna/v1/auth/me", {
    token,
  });

  const payload = (await response.json().catch(() => null)) as
    | { user?: unknown; message?: string }
    | null;

  if (!response.ok) {
    const nextResponse = NextResponse.json(
      {
        message: payload?.message ?? "Não foi possível validar a sessão.",
      },
      { status: response.status || 401 },
    );

    nextResponse.cookies.set({
      name: SESSION_COOKIE_NAME,
      value: "",
      httpOnly: true,
      sameSite: "lax",
      secure: process.env.NODE_ENV === "production",
      path: "/",
      expires: new Date(0),
    });

    return nextResponse;
  }

  return NextResponse.json(payload);
}
