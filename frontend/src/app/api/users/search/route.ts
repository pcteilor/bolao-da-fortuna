import { cookies } from "next/headers";
import { NextRequest, NextResponse } from "next/server";
import {
  SESSION_COOKIE_NAME,
  wordpressFetch,
} from "@/lib/server/wordpress";

export async function GET(request: NextRequest) {
  const token = (await cookies()).get(SESSION_COOKIE_NAME)?.value;

  if (!token) {
    return NextResponse.json(
      { message: "Sessão não encontrada." },
      { status: 401 },
    );
  }

  const query = request.nextUrl.searchParams.get("q") ?? "";
  const response = await wordpressFetch(
    `/wp-json/bolao-da-fortuna/v1/users/search?q=${encodeURIComponent(query)}`,
    {
      token,
    },
  );
  const payload = await response.json().catch(() => null);

  return NextResponse.json(payload, { status: response.status });
}
