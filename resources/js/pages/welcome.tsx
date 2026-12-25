import { usePreference } from "../layouts/ui";

const copy = {
  en: {
    title: "Personal finance,",
    accent: "on your terms.",
    body: "FinWise is a self-hosted space for your money. Keep your profile and security settings in your own private workspace.",
    more: "About this preview",
    detail:
      "Sign in with your FinWise email and password. Track spending, transfers and balances by currency.",
    theme: "Appearance",
    modes: ["System", "Light", "Dark"],
    label: "Private preview",
    lang: "Language",
    footer: "Self-hosted personal finance",
  },
  ms: {
    title: "Kewangan peribadi,",
    accent: "cara anda.",
    body: "FinWise ialah ruang kewangan yang anda hos sendiri. Urus profil dan keselamatan dalam ruang kerja peribadi anda.",
    more: "Tentang pratonton ini",
    detail:
      "Log masuk dengan e-mel dan kata laluan FinWise anda. Jejaki perbelanjaan, pindahan dan baki mengikut mata wang.",
    theme: "Paparan",
    modes: ["Sistem", "Cerah", "Gelap"],
    label: "Pratonton peribadi",
    lang: "Bahasa",
    footer: "Kewangan peribadi dihos sendiri",
  },
};
export default function Welcome({
  locale,
  signedIn = false,
}: {
  locale: string;
  signedIn?: boolean;
}) {
  const [lang, setLang] = usePreference(
    "language",
    locale === "ms" ? "ms" : "en",
  );
  const [mode, setMode] = usePreference("appearance", "system");
  const t = copy[lang === "ms" ? "ms" : "en"];
  return (
    <div className="canvas" data-mode={mode} lang={lang}>
      <header>
        <div className="brand">
          <img src="/finwise.png" alt="" width="40" height="36" />
          FinWise
        </div>
        <div className="flex items-center gap-2">
          <select
            aria-label={t.lang}
            value={lang}
            onChange={(e) => setLang(e.target.value === "ms" ? "ms" : "en")}
          >
            <option value="en">EN</option>
            <option value="ms">BM</option>
          </select>
          <select
            aria-label={t.theme}
            value={mode}
            onChange={(e) => setMode(e.target.value)}
          >
            {["system", "light", "dark"].map((key, i) => (
              <option key={key} value={key}>
                {t.modes[i]}
              </option>
            ))}
          </select>
        </div>
      </header>
      <main>
        <section>
          <p className="eyebrow">{t.label}</p>
          <h1>
            {t.title}
            <br />
            <em>{t.accent}</em>
          </h1>
          <p className="intro">{t.body}</p>
          <a
            className="action"
            href={(signedIn ? "/dashboard" : "/login") + "?lang=" + lang}
          >
            {signedIn
              ? lang === "ms"
                ? "Ruang kerja"
                : "My workspace"
              : lang === "ms"
                ? "Log masuk"
                : "Sign in"}
          </a>
          <details>
            <summary>{t.more}</summary>
            <p>{t.detail}</p>
          </details>
        </section>
        <svg viewBox="0 0 500 520" aria-hidden="true">
          <defs>
            <clipPath id="arch">
              <path d="M40 490V240a210 210 0 0 1 420 0v250Z" />
            </clipPath>
            <linearGradient id="sky" x2="0" y2="1">
              <stop stopColor="#64dcd5" />
              <stop offset=".7" stopColor="#e3f9dd" />
            </linearGradient>
          </defs>
          <g clipPath="url(#arch)">
            <rect width="500" height="520" fill="url(#sky)" />
            <circle cx="299" cy="182" r="76" fill="#fff5c9" />
            {["#70d0b7", "#33b9ab", "#0d9293", "#086f79", "#104e60"].map(
              (color, i) => (
                <g key={color} transform={`translate(0 ${i * 45})`}>
                  <path
                    d={
                      i % 2
                        ? "M0 148Q170 150 310 277T550 288V550H0Z"
                        : "M0 302C246 350 260 122 510 144V550H0Z"
                    }
                    fill={color}
                  />
                </g>
              ),
            )}
            {Array.from({ length: 16 }, (_, i) => (
              <path
                key={i}
                d={`M0 ${495 + i * 8} Q240 ${390 + i * 12} 510 ${452 - i * 7}`}
                fill="none"
                stroke="#96f8df"
                opacity=".45"
              />
            ))}
          </g>
        </svg>
      </main>
      <footer>
        FinWise <span>{t.footer}</span>
      </footer>
    </div>
  );
}
