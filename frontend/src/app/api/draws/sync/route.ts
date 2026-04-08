import { cookies } from "next/headers";
import { NextResponse } from "next/server";
import {
  SESSION_COOKIE_NAME,
  wordpressFetch,
} from "@/lib/server/wordpress";

function unauthorized() {
  return NextResponse.json({ message: "Sessão não encontrada." }, { status: 401 });
}

export async function POST() {
  const token = (await cookies()).get(SESSION_COOKIE_NAME)?.value;

  if (!token) {
    return unauthorized();
  }

  const response = await wordpressFetch("/wp-json/bolao-da-fortuna/v1/sync-draws", {
    method: "POST",
    token,
    body: JSON.stringify({}),
  });
  const payload = await response.json().catch(() => null);

  return NextResponse.json(payload, { status: response.status });
}
