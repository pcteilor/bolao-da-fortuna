import { cookies } from "next/headers";
import { NextRequest, NextResponse } from "next/server";
import {
  SESSION_COOKIE_NAME,
  wordpressFetch,
} from "@/lib/server/wordpress";

function unauthorized() {
  return NextResponse.json({ message: "Sessão não encontrada." }, { status: 401 });
}

export async function GET() {
  const token = (await cookies()).get(SESSION_COOKIE_NAME)?.value;

  if (!token) {
    return unauthorized();
  }

  const response = await wordpressFetch("/wp-json/bolao-da-fortuna/v1/pools", {
    token,
  });
  const payload = await response.json().catch(() => null);

  return NextResponse.json(payload, { status: response.status });
}

export async function POST(request: NextRequest) {
  const token = (await cookies()).get(SESSION_COOKIE_NAME)?.value;

  if (!token) {
    return unauthorized();
  }

  const body = await request.json().catch(() => null);
  const response = await wordpressFetch("/wp-json/bolao-da-fortuna/v1/pools", {
    method: "POST",
    token,
    body: JSON.stringify(body ?? {}),
  });
  const payload = await response.json().catch(() => null);

  return NextResponse.json(payload, { status: response.status });
}
