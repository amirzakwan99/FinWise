export async function write(
  path: string,
  method: string,
  body: FormData,
  key?: string,
) {
  body.set("_method", method);
  const csrf =
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
      ?.content ?? "";
  try {
    const response = await fetch(path, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": csrf,
        ...(key ? { "Idempotency-Key": key } : {}),
      },
      body,
      redirect: "error",
    });
    if (response.ok) return null;
    if (response.status === 422)
      return Object.keys((await response.json()).errors ?? {})[0] ?? "invalid";
    return response.status === 403
      ? "denied"
      : response.status === 409
        ? "conflict"
        : "error";
  } catch {
    return "offline";
  }
}
