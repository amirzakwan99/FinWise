import { useState, type ReactNode, type FormEvent } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { messages } from "../features/identity/messages";

type Screen =
  | "login"
  | "register"
  | "forgot"
  | "reset"
  | "challenge"
  | "verify"
  | "workspace";
type Profile = {
  name: string;
  email: string;
  timezone: string;
  workspace_name: string;
  workspace_id: string;
  other_sessions: number;
  mfa: boolean;
};
type Props = {
  screen: Screen;
  locale?: string;
  registration?: boolean;
  profile?: Profile;
  zones?: string[];
};
type Result = {
  two_factor?: boolean;
  secret?: string;
  codes?: string[];
  errors?: Record<string, string[]>;
};
type Copy = typeof messages.en;

function Send({
  children,
  action,
  label,
  t,
  method = "POST",
  success,
  confirm = false,
}: {
  children?: ReactNode;
  action: string;
  label: string;
  t: Copy;
  method?: string;
  success: (result: Result) => void;
  confirm?: boolean;
}) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy || (confirm && !window.confirm(t.warning))) return;
    const form = event.currentTarget;
    setBusy(true);
    setError("");
    try {
      const response = await fetch(action, {
        method,
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN":
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
              ?.content ?? "",
        },
        body: JSON.stringify(Object.fromEntries(new FormData(form))),
      });
      const data: Result = response.headers
        .get("content-type")
        ?.includes("application/json")
        ? await response.json()
        : {};
      if (!response.ok || response.redirected) {
        const field = Object.keys(data.errors ?? {})[0];
        const input = field ? form.elements.namedItem(field) : null;
        if (input instanceof HTMLElement) input.focus();
        setError(
          response.status === 429
            ? t.slow
            : [401, 419].includes(response.status)
              ? t.expired
              : field && data.errors
                ? t === messages.en
                  ? data.errors[field][0]
                  : t.invalid
                : t.failed,
        );
        return;
      }
      form.reset();
      success(data);
    } catch {
      setError(t.failed);
    } finally {
      setBusy(false);
    }
  }
  return (
    <form onSubmit={submit} method="post" aria-busy={busy}>
      {children}
      {error && <p role="alert">{error}</p>}
      <button className="action" disabled={busy}>
        {busy ? t.busy : label}
      </button>
    </form>
  );
}

function Current({ t }: { t: Copy }) {
  return (
    <label>
      {t.current}
      <input
        type="password"
        name="current_password"
        autoComplete="current-password"
        required
      />
    </label>
  );
}
function NewPassword({ t }: { t: Copy }) {
  return (
    <>
      <label>
        {t.next}
        <input
          type="password"
          name="password"
          autoComplete="new-password"
          minLength={12}
          maxLength={128}
          required
        />
      </label>
      <small>{t.minimum}</small>
      <label>
        {t.repeat}
        <input
          type="password"
          name="password_confirmation"
          autoComplete="new-password"
          required
        />
      </label>
    </>
  );
}
function Code({ t }: { t: Copy }) {
  return (
    <label>
      {t.code}
      <input
        name="code"
        inputMode="numeric"
        pattern="[0-9]{6}"
        autoComplete="one-time-code"
        required
      />
    </label>
  );
}

function Factor({ t, enabled }: { t: Copy; enabled: boolean }) {
  const [secret, setSecret] = useState("");
  const [codes, setCodes] = useState<string[]>([]);
  const path = "/user/two-factor/";
  if (codes.length)
    return (
      <div role="status">
        <p>{t.backup}</p>
        <ul>
          {codes.map((code) => (
            <li key={code}>
              <code>{code}</code>
            </li>
          ))}
        </ul>
        <a className="action" href="/workspace">
          {t.done}
        </a>
      </div>
    );
  if (secret)
    return (
      <Send
        key="confirm"
        action={path + "confirm"}
        label={t.confirm}
        t={t}
        success={(r) => {
          setSecret("");
          setCodes(r.codes ?? []);
        }}
      >
        <p>{t.setup}</p>
        <code>{secret}</code>
        <Code t={t} />
        <Current t={t} />
      </Send>
    );
  return (
    <>
      <p>{enabled ? t.on : t.off}</p>
      {enabled ? (
        <>
          <Send
            action={path + "regenerate"}
            label={t.replace}
            t={t}
            confirm
            success={(r) => setCodes(r.codes ?? [])}
          >
            <Current t={t} />
          </Send>
          <Send
            action={path + "disable"}
            label={t.disable}
            t={t}
            confirm
            success={() => location.reload()}
          >
            <Current t={t} />
          </Send>
        </>
      ) : (
        <Send
          key="enable"
          action={path + "enable"}
          label={t.enable}
          t={t}
          success={(r) => setSecret(r.secret ?? "")}
        >
          <Current t={t} />
        </Send>
      )}
    </>
  );
}

export default function Identity({
  screen,
  locale,
  registration,
  profile,
  zones,
}: Props) {
  const params = new URLSearchParams(location.search);
  const lang =
    (locale ?? params.get("lang") ?? localStorage.getItem("language")) === "ms"
      ? "ms"
      : "en";
  const t = messages[lang];
  const [email, setEmail] = useState(
    profile?.email ?? params.get("email") ?? "",
  );
  const [recovery, setRecovery] = useState(false);
  const [sent, setSent] = useState(false);
  const url = (path: string) => path + "?lang=" + lang;
  const logout = (
    <Send
      action="/logout"
      label={t.signOut}
      t={t}
      success={() => location.assign("/")}
    />
  );
  const saved = () => location.assign("/workspace?saved=1");
  if (profile)
    return (
      <AppLayout actions={logout} lang={lang} capabilities={enabled}>
        <div lang={lang} className="settings">
          <p className="eyebrow">{t.workspace}</p>
          <h1>{profile.workspace_name}</h1>
          {params.has("saved") && <p role="status">{t.saved}</p>}
          <section>
            <h2 id="profile" tabIndex={-1}>
              {t.profile}
            </h2>
            <Send
              t={t}
              action={"/workspace/" + profile.workspace_id}
              method="PUT"
              label={t.save}
              success={saved}
            >
              <label>
                {t.name}
                <input
                  name="name"
                  autoComplete="name"
                  required
                  maxLength={100}
                  defaultValue={profile.name}
                />
              </label>
              <label>
                {t.workspaceName}
                <input
                  name="workspace_name"
                  maxLength={100}
                  required
                  defaultValue={profile.workspace_name}
                />
              </label>
              <label>
                {t.email}
                <input
                  type="email"
                  name="email"
                  autoComplete="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                />
              </label>
              {email !== profile.email && (
                <>
                  <small>{t.emailHint}</small>
                  <Current t={t} />
                </>
              )}
              <label>
                {t.language}
                <select name="locale" defaultValue={lang}>
                  <option value="en">English</option>
                  <option value="ms">Bahasa Melayu</option>
                </select>
              </label>
              <label>
                {t.timezone}
                <select name="timezone" defaultValue={profile.timezone}>
                  {zones?.map((zone) => (
                    <option key={zone}>{zone}</option>
                  ))}
                </select>
              </label>
            </Send>
          </section>
          <section>
            <h2 id="security" tabIndex={-1}>
              {t.change}
            </h2>
            <Send
              t={t}
              method="PUT"
              action="/user/password"
              label={t.change}
              success={saved}
            >
              <Current t={t} />
              <NewPassword t={t} />
            </Send>
          </section>
          <section>
            <h2>{t.two}</h2>
            <Factor t={t} enabled={profile.mfa} />
          </section>
          <section>
            <h2>
              {t.sessions} ({profile.other_sessions})
            </h2>
            <Send
              t={t}
              action="/user/sessions"
              method="DELETE"
              confirm
              label={t.revoke}
              success={saved}
            >
              <Current t={t} />
            </Send>
          </section>
        </div>
      </AppLayout>
    );
  const paths = {
    login: "/login",
    register: "/register",
    forgot: "/forgot-password",
    reset: "/reset-password",
    challenge: "/two-factor-challenge",
    verify: "/email/verification-notification",
    workspace: "/workspace",
  };
  function next(data: Result) {
    if (screen === "forgot" || screen === "verify") {
      setSent(true);
      return;
    }
    location.assign(
      url(
        data.two_factor
          ? "/two-factor-challenge"
          : screen === "reset"
            ? "/login"
            : screen === "register"
              ? "/email/verify"
              : "/dashboard",
      ),
    );
  }
  return (
    <AppLayout
      lang={lang}
      actions={screen === "verify" ? logout : <a href="/">{t.back}</a>}
    >
      <section className="auth-panel" lang={lang}>
        <h1>{t[screen]}</h1>
        {screen === "verify" && <p>{t.verifyHelp}</p>}
        <Send
          key={screen + recovery}
          action={paths[screen]}
          t={t}
          label={
            screen === "forgot"
              ? t.send
              : screen === "verify"
                ? t.resend
                : screen === "challenge"
                  ? t.confirm
                  : t[screen]
          }
          success={next}
        >
          {screen === "register" && (
            <label>
              {t.name}
              <input name="name" autoComplete="name" maxLength={100} required />
            </label>
          )}
          {screen === "reset" && (
            <input
              type="hidden"
              name="token"
              value={location.pathname.split("/").pop()}
            />
          )}
          {["login", "register", "forgot", "reset"].includes(screen) && (
            <label>
              {t.email}
              <input
                name="email"
                type="email"
                autoComplete="username"
                defaultValue={email}
                required
              />
            </label>
          )}
          {screen === "login" && (
            <label>
              {t.password}
              <input
                name="password"
                type="password"
                autoComplete="current-password"
                required
              />
            </label>
          )}
          {["register", "reset"].includes(screen) && <NewPassword t={t} />}
          {screen === "challenge" &&
            (recovery ? (
              <label>
                {t.recovery}
                <input name="recovery_code" autoComplete="off" required />
              </label>
            ) : (
              <Code t={t} />
            ))}
        </Send>
        {sent && <p role="status">{t.sent}</p>}
        {screen === "challenge" && (
          <button className="text-link" onClick={() => setRecovery(!recovery)}>
            {recovery ? t.useCode : t.useRecovery}
          </button>
        )}
        {screen === "login" ? (
          <>
            <a href={url("/forgot-password")}>{t.forgot}</a>
            {registration ? (
              <a href={url("/register")}>{t.register}</a>
            ) : (
              <small>{t.operator}</small>
            )}
          </>
        ) : (
          screen !== "verify" && <a href={url("/login")}>{t.login}</a>
        )}
      </section>
    </AppLayout>
  );
}
