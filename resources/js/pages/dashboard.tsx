import { useContext, useState } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import {
  Amount,
  Dates,
  Notice,
  Preferences,
  Table,
  words,
  type Lang,
} from "../layouts/ui";
import { Row, activity, type Entry } from "./journal";

const labels = {
  en: {
    heading: "Overview",
    net: "Cash flow · income less expenses",
    rate: "Savings rate",
    undefined: "No income",
    monthly: "Monthly income and expenses",
    categories: "Spending by category",
    recent: "Recent activity",
    balances: "Balances at period end",
    hide: "Hide",
    show: "Show",
    owed: "Owed",
    period: "Month",
    guide: "Create your first account to start tracking money.",
    view: "View activity",
    apply: "Apply dates",
    range: "Choose an end date on or after the start date.",
    visibility: "Hiding a balance leaves totals unchanged.",
  },
  ms: {
    heading: "Ringkasan",
    net: "Aliran tunai · pendapatan tolak belanja",
    rate: "Kadar simpanan",
    undefined: "Tiada pendapatan",
    monthly: "Pendapatan dan belanja bulanan",
    categories: "Belanja mengikut kategori",
    recent: "Aktiviti terkini",
    balances: "Baki akhir tempoh",
    hide: "Sorok",
    show: "Tunjuk",
    owed: "Hutang",
    period: "Bulan",
    guide: "Cipta akaun pertama anda untuk mula menjejak wang.",
    view: "Lihat aktiviti",
    apply: "Guna tarikh",
    range: "Tarikh akhir mesti pada atau selepas tarikh mula.",
    visibility: "Menyembunyikan baki tidak mengubah jumlah.",
  },
};
type Metric = {
  income: string;
  expense: string;
  net: string;
  rate: string | null;
  category?: string;
  month?: string;
};
type Account = {
  id: string;
  name: string;
  balance: string;
  currency: string;
  nature: string;
  archived_at?: string;
};
type Props = {
  goalCount?: number;
  lang: Lang;
  workspace: string;
  from: string;
  to: string;
  summary: Record<
    string,
    { total: Metric; months: Metric[]; categories?: Metric[] }
  >;
  accounts: { data: Account[]; next_page_url?: string; prev_page_url?: string };
  recent: Entry[];
  currencies: Record<string, number>;
};
const abs = (x: string) => BigInt(x.replace(/^-/, ""));
function Chart({
  rows,
  currency,
  digits,
  monthly = false,
}: {
  rows: Metric[];
  currency: string;
  digits: number;
  monthly?: boolean;
}) {
  const { lang, hidden } = useContext(Preferences);
  const t = { ...labels[lang], ...activity[lang] };
  const title = monthly ? t.monthly : t.categories;
  const fields = monthly
    ? (["income", "expense"] as const)
    : (["expense"] as const);
  const max = rows.reduce(
    (m, r) =>
      fields.reduce<bigint>((n, k) => (abs(r[k]) > n ? abs(r[k]) : n), m),
    1n,
  );
  return (
    <div className="sheet">
      <h2>{title}</h2>
      {!hidden && (
        <div className="plot" aria-hidden="true">
          {rows.map((r) => (
            <div key={r.month ?? r.category}>
              <strong>{r.month ?? r.category}</strong>
              {fields.map((k) => (
                <div className="series" key={k}>
                  <span>
                    {t[k]} {r[k].startsWith("-") ? "−" : ""}
                  </span>
                  <i
                    data-kind={k}
                    style={{ width: String((abs(r[k]) * 100n) / max) + "%" }}
                  />
                </div>
              ))}
            </div>
          ))}
        </div>
      )}
      <Table caption={title + " · " + currency}>
        <thead>
          <tr>
            <th>{monthly ? t.period : t.category}</th>
            {fields.map((k) => (
              <th key={k}>{t[k]}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r) => (
            <tr key={r.month ?? r.category}>
              <th scope="row">{r.month ?? r.category}</th>
              {fields.map((k) => (
                <td key={k}>
                  <Amount minor={r[k]} currency={currency} digits={digits} />
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </Table>
    </div>
  );
}
function Overview({
  goalCount,
  workspace,
  from,
  to,
  summary,
  accounts,
  recent,
  currencies,
}: Props) {
  const { lang, hidden } = useContext(Preferences);
  const t = { ...words[lang], ...labels[lang], ...activity[lang] };
  const [muted, setMuted] = useState<string[]>([]);
  const [invalid, setInvalid] = useState(false);
  return (
    <div className="book overview">
      <p className="eyebrow">{workspace}</p>
      <h1>{t.heading}</h1>
      {goalCount !== undefined && (
        <a className="text-link" href="/savings">
          {lang === "ms" ? "Matlamat aktif" : "Active savings goals"} ·{" "}
          {goalCount}
        </a>
      )}
      <form
        className="search"
        onSubmit={(e) => {
          const d = new FormData(e.currentTarget);
          if (
            !d.get("from") ||
            !d.get("to") ||
            String(d.get("to")) < String(d.get("from"))
          ) {
            e.preventDefault();
            setInvalid(true);
          }
        }}
      >
        <Dates from={from} to={to} />
        <button className="action">{t.apply}</button>
      </form>
      {invalid && <p role="alert">{t.range}</p>}
      {!accounts.data.length && !accounts.prev_page_url && (
        <div className="sheet">
          <h2>{t.guide}</h2>
          <a href="/accounts" className="action">
            {t.accounts}
          </a>
        </div>
      )}
      {Object.entries(summary).map(
        ([currency, { total, months, categories }]) => (
          <section key={currency}>
            <h2>{currency}</h2>
            <div className="metrics">
              {(["income", "expense", "net", "rate"] as const).map((k) => (
                <div key={k} className="sheet">
                  <span>{t[k]}</span>
                  <strong>
                    {k === "rate" ? (
                      hidden ? (
                        "••••"
                      ) : total.rate === null ? (
                        t.undefined
                      ) : (
                        total.rate + "%"
                      )
                    ) : (
                      <Amount
                        minor={total[k]}
                        currency={currency}
                        digits={currencies[currency]}
                      />
                    )}
                  </strong>
                </div>
              ))}
            </div>
            <div className="panels">
              <Chart
                rows={months}
                monthly
                currency={currency}
                digits={currencies[currency]}
              />
              {categories && (
                <Chart
                  rows={categories}
                  currency={currency}
                  digits={currencies[currency]}
                />
              )}
            </div>
          </section>
        ),
      )}
      {!recent.length && <Notice state="empty" />}
      <div className="panels">
        <section className="sheet">
          <h2>{t.balances}</h2>
          <small>{t.visibility}</small>
          {accounts.data.map((a) => (
            <div className="entry balance-row" key={a.id}>
              <strong>
                {a.name} {a.nature === "liability" && " · " + t.owed}
              </strong>
              {!muted.includes(a.id) && (
                <Amount
                  minor={a.balance}
                  currency={a.currency}
                  digits={currencies[a.currency]}
                />
              )}
              <button
                className="text-link"
                type="button"
                onClick={() =>
                  setMuted(
                    muted.includes(a.id)
                      ? muted.filter((id) => id !== a.id)
                      : [...muted, a.id],
                  )
                }
              >
                {muted.includes(a.id) ? t.show : t.hide}
              </button>
            </div>
          ))}
          <div className="tabs">
            {accounts.prev_page_url && (
              <a href={accounts.prev_page_url}>{t.prev}</a>
            )}
            {accounts.next_page_url && (
              <a href={accounts.next_page_url}>{t.next}</a>
            )}
          </div>
        </section>
        <section className="sheet">
          <h2>{t.recent}</h2>
          {recent.map((item) => (
            <Row
              key={item.id}
              item={item}
              lang={lang}
              digits={currencies[item.currency]}
            />
          ))}
          <a
            className="text-link"
            href={"/transactions?from=" + from + "&to=" + to}
          >
            {t.view}
          </a>
        </section>
      </div>
    </div>
  );
}
export default function Dashboard(props: Props) {
  return (
    <AppLayout lang={props.lang} capabilities={enabled}>
      <Overview {...props} />
    </AppLayout>
  );
}
