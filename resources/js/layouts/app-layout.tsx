import { usePage } from "@inertiajs/react";
import { useEffect, useState, type ReactNode } from "react";
import {
  Preferences,
  words,
  Dialog,
  Notice,
  usePreference,
  type Lang,
} from "./ui";

const names: Record<string, [string, string]> = {
  commitments: ["Commitments", "Komitmen"],
  savings: ["Savings", "Simpanan"],
  imports: ["CSV imports", "Import CSV"],
  reconcile: ["Reconciliation", "Penyelarasan"],
  analytics: ["Analytics", "Analisis"],
  debts: ["Loans", "Pinjaman"],
  investments: ["Investments", "Pelaburan"],
  networth: ["Net worth", "Nilai bersih"],
  calendar: ["Calendar", "Kalendar"],
  reports: ["Reports", "Laporan"],
  recurring: ["Recurring", "Berulang"],
};
function ModuleLinks({ lang }: { lang: Lang }) {
  const { modules } = usePage().props;
  return Array.isArray(modules)
    ? modules.map(
        (key: string) =>
          names[key] && (
            <a key={key} href={"/" + key}>
              {names[key][lang === "en" ? 0 : 1]}
            </a>
          ),
      )
    : null;
}
function BudgetLink({ lang }: { lang: Lang }) {
  const { budgetsEnabled } = usePage().props;
  return budgetsEnabled === true ? (
    <a
      href="/budgets"
      aria-current={location.pathname === "/budgets" ? "page" : undefined}
    >
      {words[lang].budgets}
    </a>
  ) : null;
}
const routes = [
  { key: "home", href: "/dashboard" },
  { key: "activity", href: "/transactions" },
  { key: "accounts", href: "/accounts" },
  { key: "workspace", href: "/workspace" },
] as const;
export const enabled = routes.map((r) => r.key);
type Capability = (typeof routes)[number]["key"];

export default function AppLayout({
  children,
  actions,
  lang = "en",
  capabilities = [],
}: {
  children?: ReactNode;
  actions?: ReactNode;
  lang?: Lang;
  capabilities?: Capability[];
}) {
  const [mode, setMode] = usePreference("appearance", "system");
  const [privacy, setPrivacy] = usePreference("mask", "off");
  const [online, setOnline] = useState(navigator.onLine);
  useEffect(() => {
    const sync = () => setOnline(navigator.onLine);
    window.addEventListener("online", sync);
    window.addEventListener("offline", sync);
    return () => {
      window.removeEventListener("online", sync);
      window.removeEventListener("offline", sync);
    };
  }, []);
  const t = words[lang];
  const links = routes.filter((route) => capabilities.includes(route.key));
  return (
    <Preferences.Provider value={{ lang, hidden: privacy === "on" }}>
      <div
        className={links.length ? "canvas private-shell" : "canvas"}
        data-mode={mode}
        lang={lang}
      >
        <header>
          <div className="brand">
            <img src="/finwise.png" alt="" width="40" height="36" />
            FinWise
          </div>
          {actions}
        </header>
        {links.length > 0 && (
          <nav>
            {links.map((route) => (
              <a
                key={route.key}
                href={route.href}
                aria-current={
                  location.pathname === route.href ? "page" : undefined
                }
              >
                {t[route.key]}
              </a>
            ))}
            <Dialog label={t.quick}>
              <a href="/transactions#add">{t.add}</a>
              <a href="/workspace#profile">{t.profile}</a>
              <a href="/workspace#security">{t.security}</a>
            </Dialog>
            <Dialog label={t.more}>
              <ModuleLinks lang={lang} />
              <BudgetLink lang={lang} />
              <a href="/accounts">{t.accounts}</a>
              <a href="/workspace">{t.workspace}</a>
              <label>
                {t.theme}
                <select value={mode} onChange={(e) => setMode(e.target.value)}>
                  {["system", "light", "dark"].map((m, i) => (
                    <option key={m} value={m}>
                      {t.modes[i]}
                    </option>
                  ))}
                </select>
              </label>
              <button
                type="button"
                aria-pressed={privacy === "on"}
                onClick={() => setPrivacy(privacy === "on" ? "off" : "on")}
              >
                {t.mask}
              </button>
            </Dialog>
          </nav>
        )}
        <main className="identity">
          {!online && (
            <Notice state="offline" retry={() => location.reload()} />
          )}
          {children}
        </main>
      </div>
    </Preferences.Provider>
  );
}
