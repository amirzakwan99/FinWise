import {
  createContext,
  useContext,
  useState,
  useId,
  useRef,
  type ReactNode,
  type InputHTMLAttributes,
} from "react";

export const words = {
  en: {
    budgets: "Budgets",
    home: "Home",
    activity: "Activity",
    add: "Add",
    accounts: "Accounts",
    workspace: "Workspace",
    more: "More",
    quick: "Quick actions",
    theme: "Appearance",
    modes: ["System", "Light", "Dark"],
    mask: "Hide amounts",
    close: "Close",
    from: "From",
    to: "Through",
    empty: "Nothing here yet",
    busy: "Loading…",
    error: "Something went wrong",
    offline: "Offline",
    denied: "Access denied",
    retry: "Retry",
    profile: "Edit profile",
    security: "Change password",
  },
  ms: {
    budgets: "Bajet",
    home: "Utama",
    activity: "Aktiviti",
    add: "Tambah",
    accounts: "Akaun",
    workspace: "Ruang kerja",
    more: "Lagi",
    quick: "Tindakan pantas",
    theme: "Paparan",
    modes: ["Sistem", "Cerah", "Gelap"],
    mask: "Sembunyikan amaun",
    close: "Tutup",
    from: "Dari",
    to: "Hingga",
    empty: "Belum ada rekod",
    busy: "Memuatkan…",
    error: "Ralat berlaku",
    offline: "Di luar talian",
    denied: "Akses ditolak",
    retry: "Cuba lagi",
    profile: "Edit profil",
    security: "Tukar kata laluan",
  },
};
export type Lang = keyof typeof words;
export const Preferences = createContext<{ lang: Lang; hidden: boolean }>({
  lang: "en",
  hidden: false,
});
export function usePreference(key: string, fallback: string) {
  const [value, set] = useState(() => localStorage.getItem(key) ?? fallback);
  return [
    value,
    (next: string) => {
      localStorage.setItem(key, next);
      set(next);
    },
  ] as const;
}
export function Amount({
  minor,
  currency = "MYR",
  digits = 2,
}: {
  minor: string;
  currency?: string;
  digits?: number;
}) {
  const { hidden, lang } = useContext(Preferences);
  if (hidden) return <span>••••</span>;
  const parts = new Intl.NumberFormat(lang + "-MY", {
    style: "currency",
    currency,
    currencyDisplay: "code",
    minimumFractionDigits: digits,
    maximumFractionDigits: digits,
  });
  const abs = minor.replace(/^-/, "").padStart(digits + 1, "0");
  const whole = BigInt(abs.slice(0, abs.length - digits));
  return (
    <bdi>
      {minor.startsWith("-") ? "−" : ""}
      {parts
        .formatToParts(whole)
        .map((p) => (p.type === "fraction" ? abs.slice(-digits) : p.value))
        .join("")}
    </bdi>
  );
}
export function Field({
  label,
  error,
  ...props
}: InputHTMLAttributes<HTMLInputElement> & { label: string; error?: string }) {
  const id = useId();
  return (
    <label>
      {label}
      <input
        {...props}
        aria-invalid={!!error}
        aria-describedby={error ? id : undefined}
      />
      {error && (
        <small role="alert" id={id}>
          {error}
        </small>
      )}
    </label>
  );
}
export function Dates({ from, to }: { from?: string; to?: string }) {
  const t = words[useContext(Preferences).lang];
  return (
    <div className="dates">
      <Field label={t.from} type="date" name="from" defaultValue={from} />
      <Field label={t.to} name="to" type="date" defaultValue={to} />
    </div>
  );
}
export function Table({
  caption,
  children,
}: {
  caption: string;
  children: ReactNode;
}) {
  return (
    <div
      className="scroll-table"
      tabIndex={0}
      role="region"
      aria-label={caption}
    >
      <table>
        <caption>{caption}</caption>
        {children}
      </table>
    </div>
  );
}
export function Notice({
  state,
  retry,
}: {
  state: "empty" | "busy" | "error" | "offline" | "denied";
  retry?: () => void;
}) {
  const t = words[useContext(Preferences).lang];
  return (
    <div role={state === "empty" || state === "busy" ? "status" : "alert"}>
      {t[state]}{" "}
      {retry && (
        <button type="button" className="text-link" onClick={retry}>
          {t.retry}
        </button>
      )}
    </div>
  );
}
export function Dialog({
  label,
  children,
}: {
  label: string;
  children: ReactNode;
}) {
  const dialog = useRef<HTMLDialogElement>(null);
  const t = words[useContext(Preferences).lang];
  return (
    <>
      <button
        type="button"
        aria-haspopup="dialog"
        onClick={() => dialog.current?.showModal()}
      >
        {label}
      </button>
      <dialog
        onClick={(e) => {
          if (e.target instanceof HTMLAnchorElement) dialog.current?.close();
        }}
        ref={dialog}
        aria-label={label}
      >
        <h2>{label}</h2>
        {children}
        <button type="button" onClick={() => dialog.current?.close()}>
          {t.close}
        </button>
      </dialog>
    </>
  );
}
