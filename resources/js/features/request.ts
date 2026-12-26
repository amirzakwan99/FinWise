/** One UUID per form, reused when retrying the same submission. */
export function idempotencyKey(): string {
  if (typeof crypto.randomUUID === "function") return crypto.randomUUID();

  // HTTP LAN origins can use getRandomValues but lack randomUUID.
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, "0")).join(
    "",
  );
  return [
    hex.slice(0, 8),
    hex.slice(8, 12),
    hex.slice(12, 16),
    hex.slice(16, 20),
    hex.slice(20),
  ].join("-");
}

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
