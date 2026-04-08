import { NextRequest, NextResponse } from "next/server";

const SESSION_COOKIE_NAME = "bolao_da_fortuna_session";

export function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;
  const hasSession = Boolean(request.cookies.get(SESSION_COOKIE_NAME)?.value);

  if (pathname.startsWith("/painel") && !hasSession) {
    const loginUrl = new URL("/login", request.url);

    if (pathname !== "/painel" || search) {
      loginUrl.searchParams.set("next", `${pathname}${search}`);
    }

    return NextResponse.redirect(loginUrl);
  }

  if (pathname === "/login" && hasSession) {
    return NextResponse.redirect(new URL("/painel", request.url));
  }

  return NextResponse.next();
}

export const config = {
  matcher: ["/login", "/painel/:path*"],
};
