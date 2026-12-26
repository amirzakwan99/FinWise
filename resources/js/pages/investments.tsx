import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, type Lang } from "../layouts/ui";
import { Options, Submit, type Choice } from "../features/module";
import { useContext, useState } from "react";
import { Preferences } from "../layouts/ui";
type Props = {
  lang: Lang;
  today: string;
  currencies: Record<string, number>;
  accounts: Choice[];
  categories: Choice[];
  items: (Choice & { kind: string; account_id: string; currency: string })[];
  id: string;
  position: null | {
    units: string;
    basis: string;
    realized: string;
    fees: string;
    distributions: string;
    gain: string | null;
    market: string | null;
    priced: string | null;
    stale: boolean;
    valid: boolean;
  };
  prices: {
    data: { price: string; as_of: string }[];
    next_page_url: string | null;
    prev_page_url: string | null;
  };
};
function Portfolio({
  lang,
  today,
  currencies,
  accounts,
  categories,
  items,
  id,
  position: p,
  prices,
}: Props) {
  const { hidden } = useContext(Preferences);
  const [action, set] = useState("buy");
  const t =
    lang === "en"
      ? {
          title: "Investments",
          add: "Add instrument",
          kind: "Type",
          asset: "Unused asset",
          buy: "Buy",
          contribution: "Contribution",
          sell: "Sell",
          fee: "Fee",
          dividend: "Dividend",
          price: "Manual price",
          unit: "Unit price",
          units: "Units",
          amount: "Amount",
          category: "Category",
          date: "Date",
          save: "Save activity",
          cash: "Cash account",
          basis: "Cost basis",
          market: "Market value",
          realized: "Realized gain",
          gain: "Total return after fees",
          missing: "Price missing",
          stale: "Stale price",
          history: "Price history",
          invalid: "Check reversed purchases and undo dependent sales.",
          prev: "Previous",
          next: "Next",
          gold: "Gold",
          shares: "Shares",
        }
      : {
          title: "Pelaburan",
          add: "Tambah instrumen",
          kind: "Jenis",
          asset: "Aset baharu",
          buy: "Beli",
          contribution: "Caruman",
          sell: "Jual",
          fee: "Fi",
          dividend: "Dividen",
          price: "Harga manual",
          unit: "Harga seunit",
          units: "Unit",
          amount: "Amaun",
          category: "Kategori",
          date: "Tarikh",
          save: "Simpan aktiviti",
          cash: "Akaun tunai",
          basis: "Asas kos",
          market: "Nilai pasaran",
          realized: "Untung direalisasi",
          gain: "Jumlah pulangan selepas fi",
          missing: "Tiada harga",
          stale: "Harga lama",
          history: "Sejarah harga",
          invalid: "Semak pembelian dibatalkan dan batalkan jualan berkaitan.",
          prev: "Sebelumnya",
          next: "Seterusnya",
          gold: "Emas",
          shares: "Saham",
        };
  const available = accounts.filter(
    (a) => !items.some((i) => i.account_id === a.id),
  );
  const item = items.find((i) => i.id === id);
  const kinds: Record<string, string> = {
    epf: "EPF",
    asnb: "ASNB",
    th: "Tabung Haji",
    gold: t.gold,
    shares: t.shares,
  };
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <nav className="tabs">
        {items.map((i) => (
          <a key={i.id} href={"?instrument=" + i.id}>
            {i.name}
          </a>
        ))}
      </nav>
      <div className="columns">
        <div className="sheet">
          <Submit action="create" label={t.add} redirect="/investments">
            <label>
              {t.asset}
              <select required name="account_id">
                <Options items={available} />
              </select>
            </label>
            <label>
              {t.kind}
              <select name="kind">
                {Object.entries(kinds).map(([k, v]) => (
                  <option key={k} value={k}>
                    {v}
                  </option>
                ))}
              </select>
            </label>
          </Submit>
        </div>
        {item && p && (
          <article className="sheet">
            <h2>
              {item.name} · {kinds[item.kind]}
            </h2>
            {p.valid ? (
              <>
                <strong>
                  {t.units} {hidden ? "••••" : p.units}
                </strong>
                {(
                  [
                    "basis",
                    "realized",
                    "fees",
                    "distributions",
                    "market",
                    "gain",
                  ] as const
                ).map((k) => (
                  <p key={k}>
                    {k === "fees"
                      ? t.fee
                      : k === "distributions"
                        ? t.dividend
                        : t[k]}{" "}
                    {p[k] === null ? (
                      t.missing
                    ) : (
                      <Amount
                        minor={p[k]}
                        currency={item.currency}
                        digits={currencies[item.currency]}
                      />
                    )}
                  </p>
                ))}
                {p.priced} {p.stale && t.stale}
              </>
            ) : (
              t.invalid
            )}
          </article>
        )}
      </div>
      {item && (
        <div className="columns">
          <div className="sheet">
            <label>
              {t.kind}
              <select value={action} onChange={(e) => set(e.target.value)}>
                {(
                  [
                    "buy",
                    "sell",
                    "contribution",
                    "dividend",
                    "fee",
                    "price",
                  ] as const
                ).map((k) => (
                  <option key={k} value={k}>
                    {t[k]}
                  </option>
                ))}
              </select>
            </label>
            <Submit key={action} action={action} id={id} label={t.save}>
              <Field
                label={t.date}
                type="date"
                name="date"
                defaultValue={today}
                max={today}
                required
              />
              {action !== "price" && (
                <label>
                  {t.cash}
                  <select name="account_id" required>
                    <Options
                      items={available.filter(
                        (a) => a.currency === item.currency,
                      )}
                    />
                  </select>
                </label>
              )}
              {["fee", "dividend"].includes(action) ? (
                <>
                  <Field
                    label={t.amount}
                    name="amount"
                    inputMode="decimal"
                    required
                  />
                  <label>
                    {t.category}
                    <select name="category_id">
                      <Options items={categories} />
                    </select>
                  </label>
                </>
              ) : (
                <>
                  {action !== "price" && (
                    <Field
                      label={t.units}
                      name="quantity"
                      inputMode="decimal"
                      required
                    />
                  )}
                  <Field
                    label={t.unit + " · " + item.currency}
                    name="price"
                    inputMode="decimal"
                    required
                  />
                </>
              )}
            </Submit>
          </div>
          <section className="sheet">
            <h2>{t.history}</h2>
            {prices.data.map((x) => (
              <p key={x.as_of}>
                {x.as_of} · {item.currency} {hidden ? "••••" : x.price}
              </p>
            ))}
            {prices.prev_page_url && (
              <a href={prices.prev_page_url}>{t.prev}</a>
            )}{" "}
            {prices.next_page_url && (
              <a href={prices.next_page_url}>{t.next}</a>
            )}
          </section>
        </div>
      )}
    </div>
  );
}
export default function Investments(props: Props) {
  return (
    <AppLayout lang={props.lang} capabilities={enabled}>
      <Portfolio {...props} />
    </AppLayout>
  );
}
