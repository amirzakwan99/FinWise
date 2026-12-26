import { useState, useContext, type ReactNode, type FormEvent } from "react";
import { idempotencyKey, write } from "./request";
import { Preferences, words } from "../layouts/ui";
export function decimal(minor: string, digits: number) {
  const value = minor.padStart(digits + 1, "0");
  return digits ? value.slice(0, -digits) + "." + value.slice(-digits) : value;
}
export type Choice = { id: string; name: string; currency?: string };
export function Options({ items }: { items: Choice[] }) {
  return items.map((c) => (
    <option key={c.id} value={c.id}>
      {c.name} {c.currency}
    </option>
  ));
}
export function Submit({
  action,
  id,
  label,
  children,
  redirect,
  confirmText,
  conflict,
}: {
  action: string;
  id?: string;
  label: string;
  children?: ReactNode;
  redirect?: string;
  confirmText?: string;
  conflict?: string;
}) {
  const { lang } = useContext(Preferences);
  const t = words[lang];
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [key] = useState(idempotencyKey);
  async function send(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (busy || (confirmText && !confirm(confirmText))) return;
    const data = new FormData(e.currentTarget);
    data.set("action", action);
    if (id) data.set("id", id);
    setBusy(true);
    const result = await write(location.pathname, "POST", data, key);
    if (!result) {
      if (redirect) location.assign(redirect);
      else location.reload();
      return;
    }
    setBusy(false);
    setError(
      result === "offline"
        ? t.offline
        : result === "denied"
          ? t.denied
          : result === "conflict" && conflict
            ? conflict
            : lang === "ms"
              ? "Semak butiran dan cuba lagi."
              : "Check the details and try again.",
    );
  }
  return (
    <form onSubmit={send} aria-busy={busy}>
      {children}
      {error && <p role="alert">{error}</p>}
      <button className={children ? "action" : "text-link"} disabled={busy}>
        {busy ? t.busy : label}
      </button>
    </form>
  );
}
