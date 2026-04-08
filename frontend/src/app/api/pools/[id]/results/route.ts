import { cookies } from "next/headers";
import { NextRequest, NextResponse } from "next/server";
import {
  SESSION_COOKIE_NAME,
  wordpressFetch,
} from "@/lib/server/wordpress";

type RouteContext = {
  params: Promise<{
    id: string;
  }>;
};

function unauthorized() {
  return NextResponse.json({ message: "Sessão não encontrada." }, { status: 401 });
}

export async function GET(request: NextRequest, context: RouteContext) {
  const token = (await cookies()).get(SESSION_COOKIE_NAME)?.value;

  if (!token) {
    return unauthorized();
  }

  const { id } = await context.params;
  const search = request.nextUrl.search;
  const response = await wordpressFetch(
    `/wp-json/bolao-da-fortuna/v1/pools/${id}/results${search}`,
    {
      token,
    },
  );
  const payload = await response.json().catch(() => null);

  return NextResponse.json(payload, { status: response.status });
}
