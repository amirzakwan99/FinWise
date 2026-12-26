import { useContext, useState, type FormEvent } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import {
  Field,
  Amount,
  Preferences,
  Notice,
  Table,
  type Lang,
} from "../layouts/ui";
import { Options, type Choice } from "../features/module";
const labels = {
  en: {
    title: "Analytics",
    year: "Year",
    category: "Expense category",
    all: "All",
    view: "View",
    monthly: "Monthly",
    annual: "Yearly",
    period: "Period",
    income: "Income",
    expense: "Expenses",
    net: "Cash flow",
    expense_ratio: "Expense ratio",
    savings_rate: "Savings rate",
    scenario: "Scenario",
    run: "Calculate",
    hint: "Apply signed changes once to the selected year. No ledger changes.",
    incomeChange: "Income change",
    expenseChange: "Expense change",
    currency: "Currency",
    help: "Ratios use income as denominator. A dash means zero income. Bars show absolute size with the sign shown separately.",
    selected: "Selected category",
    error: "Check the currency and amounts.",
  },
  ms: {
    title: "Analisis",
    year: "Tahun",
    category: "Kategori belanja",
    all: "Semua",
    view: "Papar",
    monthly: "Bulanan",
    annual: "Tahunan",
    period: "Tempoh",
    income: "Pendapatan",
    expense: "Belanja",
    net: "Aliran tunai",
    expense_ratio: "Nisbah belanja",
    savings_rate: "Kadar simpanan",
    scenario: "Senario",
    run: "Kira",
    hint: "Perubahan bertanda digunakan sekali bagi tahun dipilih. Tiada perubahan lejar.",
    incomeChange: "Perubahan pendapatan",
    expenseChange: "Perubahan belanja",
    currency: "Mata wang",
    help: "Nisbah menggunakan pendapatan sebagai penyebut. Tanda sengkang bermaksud pendapatan sifar. Bar menunjukkan nilai mutlak dengan tanda berasingan.",
    selected: "Kategori dipilih",
    error: "Semak mata wang dan amaun.",
  },
};
type Metrics = { income: string; expense: string; net: string };
type Row = Metrics & {
  period: string;
  currency: string;
  selected: string;
  expense_ratio: string | null;
  savings_rate: string | null;
};
type Props = {
  lang: Lang;
  year: number;
  currencies: Record<string, number>;
  rows: Row[];
  categories: Choice[];
  category?: string;
  valuations: { label: string; minor: string; currency: string }[];
};
const metrics = ["income", "expense", "net"] as const;
const ratios = ["expense_ratio", "savings_rate"] as const;
function Content({
  lang,
  year,
  currencies,
  rows,
  categories,
  category,
  valuations,
}: Props) {
  const t = labels[lang];
  const { hidden } = useContext(Preferences);
  const [result, set] = useState<{ currency: string; projection: Metrics }>();
  const [error, fail] = useState(false);
  const [busy, wait] = useState(false);
  async function simulate(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    wait(true);
    fail(false);
    set(undefined);
    try {
      const r = await fetch("/analytics", {
        method: "POST",
        headers: {
          Accept: "application/json",
          "X-CSRF-TOKEN":
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
              ?.content ?? "",
        },
        body: new FormData(event.currentTarget),
      });
      if (!r.ok || r.redirected) throw Error();
      set(await r.json());
    } catch {
      fail(true);
    } finally {
      wait(false);
    }
  }
  const amount = (minor: string, c: string) => (
    <Amount minor={minor} currency={c} digits={currencies[c]} />
  );
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <form className="search">
        <Field
          label={t.year}
          type="number"
          name="year"
          defaultValue={year}
          required
          min={1004}
          max={9999}
        />
        <label>
          {t.category}
          <select name="category" defaultValue={category ?? ""}>
            <option value="">{t.all}</option>
            <Options items={categories} />
          </select>
        </label>
        <button className="action">{t.view}</button>
      </form>
      <p>{t.help}</p>
      {!rows.length && <Notice state="empty" />}
      {Array.from(new Set(rows.map((r) => r.currency))).map((c) => (
        <section key={c}>
          <h2>{c}</h2>
          {(["annual", "monthly"] as const).map((interval) => {
            const data = rows.filter(
              (r) =>
                r.currency === c &&
                (r.period.length === 4) === (interval === "annual"),
            );
            if (!data.length) return null;
            const abs = (s: string) => BigInt(s.replace(/^-/, ""));
            const max = data
              .flatMap((r) => metrics.map((k) => abs(r[k])))
              .reduce((a, b) => (a > b ? a : b), 1n);
            return (
              <div className="sheet" key={interval}>
                {!hidden && (
                  <div className="plot" aria-hidden="true">
                    {data.map((r) => (
                      <div key={r.period}>
                        <strong>{r.period}</strong>
                        {metrics.map((k) => (
                          <div key={k} className="series">
                            <span>
                              {t[k]} {r[k].startsWith("-") ? "−" : ""}
                            </span>
                            <i
                              data-kind={k}
                              style={{
                                width: String((abs(r[k]) * 100n) / max) + "%",
                              }}
                            />
                          </div>
                        ))}
                      </div>
                    ))}
                  </div>
                )}
                <Table caption={t[interval] + " · " + c}>
                  <thead>
                    <tr>
                      <th>{t.period}</th>
                      {metrics.map((k) => (
                        <th key={k}>{t[k]}</th>
                      ))}
                      {ratios.map((k) => (
                        <th key={k}>{t[k]}</th>
                      ))}
                      {category && <th>{t.selected}</th>}
                    </tr>
                  </thead>
                  <tbody>
                    {data.map((r) => (
                      <tr key={r.period}>
                        <th scope="row">{r.period}</th>
                        {metrics.map((k) => (
                          <td key={k}>{amount(r[k], c)}</td>
                        ))}
                        {ratios.map((k) => (
                          <td key={k}>
                            {hidden ? "••••" : r[k] === null ? "—" : r[k] + "%"}
                          </td>
                        ))}
                        {category && <td>{amount(r.selected, c)}</td>}
                      </tr>
                    ))}
                  </tbody>
                </Table>
              </div>
            );
          })}
        </section>
      ))}
      {valuations.map((v, i) => (
        <p key={i}>
          {v.label} {amount(v.minor, v.currency)}
        </p>
      ))}
      <section className="sheet">
        <h2>
          {t.scenario} · {year}
        </h2>
        <p>{t.hint}</p>
        <form onSubmit={simulate}>
          <input type="hidden" name="year" value={year} />
          <label>
            {t.currency}
            <select name="currency" defaultValue="MYR">
              {Object.keys(currencies).map((c) => (
                <option key={c}>{c}</option>
              ))}
            </select>
          </label>
          <Field
            label={t.incomeChange}
            name="income"
            defaultValue="0"
            inputMode="decimal"
            required
          />
          <Field
            label={t.expenseChange}
            name="expense"
            defaultValue="0"
            inputMode="decimal"
            required
          />
          <button className="action" disabled={busy}>
            {t.run}
          </button>
        </form>
        {error && <p role="alert">{t.error}</p>}
        {result && (
          <div role="status">
            {metrics.map((k) => (
              <div key={k} className="entry">
                {t[k]}
                {amount(result.projection[k], result.currency)}
              </div>
            ))}
          </div>
        )}
      </section>
    </div>
  );
}
export default function Analytics(props: Props) {
  return (
    <AppLayout capabilities={enabled} lang={props.lang}>
      <Content {...props} />
    </AppLayout>
  );
}
