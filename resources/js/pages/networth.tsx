import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, type Lang } from "../layouts/ui";

import { Submit } from "../features/module";
import { useContext } from "react";
import { Preferences } from "../layouts/ui";
type Snapshot = {
  as_of: string;
  target: string;
  total: string;
  covered: number;
  item_count: number;
  version: number;
};
type Props = {
  lang: Lang;
  today: string;
  currencies: Record<string, number>;
  current:
    | null
    | (Snapshot & {
        items: {
          name: string;
          source: "market" | "ledger" | "loan" | "manual";
          amount: string | null;
          currency: string;
          converted: string | null;
          valued: string | null;
          quoted: string | null;
          rate: string | null;
          stale: boolean;
        }[];
      });
  history: Snapshot[];
};
function Worth({ lang, today, currencies, current: c, history }: Props) {
  const { hidden } = useContext(Preferences);
  const t =
    lang === "en"
      ? {
          title: "Net worth",
          manual: "Off-ledger",
          name: "Unique item name",
          nature: "Type",
          asset: "Asset",
          liability: "Liability",
          amount: "Value",
          currency: "Currency",
          date: "As of",
          target: "Reporting currency",
          rate: "Reporting units per source unit",
          save: "Save valuation",
          fx: "Save exchange rate",
          refresh: "Save snapshot",
          stale: "Older than 30 days",
          partial: "Partial total",
          missing: "Missing FX",
          market: "Investment",
          ledger: "Account",
          loan: "Loan",
          unknown: "Missing valuation",
          history: "Snapshot history",
          hint: "Use the same name to revalue. Save a snapshot after changes.",
        }
      : {
          title: "Nilai bersih",
          manual: "Di luar lejar",
          name: "Nama unik",
          nature: "Jenis",
          asset: "Aset",
          liability: "Liabiliti",
          amount: "Nilai",
          currency: "Mata wang",
          date: "Pada",
          target: "Mata wang laporan",
          rate: "Unit laporan per unit asal",
          save: "Simpan penilaian",
          fx: "Simpan kadar tukaran",
          refresh: "Simpan rekod",
          stale: "Lebih 30 hari",
          partial: "Jumlah separa",
          missing: "Tiada kadar",
          market: "Pelaburan",
          ledger: "Akaun",
          loan: "Pinjaman",
          unknown: "Tiada penilaian",
          history: "Sejarah nilai",
          hint: "Guna nama sama untuk menilai semula. Simpan rekod selepas perubahan.",
        };
  const date = (
    <Field
      name="date"
      type="date"
      label={t.date}
      defaultValue={c?.as_of ?? today}
      required
      max={today}
    />
  );
  const currency = (name: "currency" | "target") => (
    <label>
      {t[name]}
      <select
        name={name}
        defaultValue={name === "target" ? (c?.target ?? "MYR") : "MYR"}
      >
        {Object.keys(currencies).map((x) => (
          <option key={x}>{x}</option>
        ))}
      </select>
    </label>
  );
  const amount = (v: string, k: string) => (
    <Amount minor={v} currency={k} digits={currencies[k]} />
  );
  const abs = (v: string) => BigInt(v.replace(/^-/, ""));
  const peak = history
    .filter((x) => x.target === c?.target)
    .reduce((m, x) => (abs(x.total) > m ? abs(x.total) : m), 1n);
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <div className="columns">
        <div className="sheet">
          <Submit action="snapshot" label={t.refresh} redirect="/networth">
            {date}
            {currency("target")}
          </Submit>
        </div>
        {c && (
          <article className="sheet">
            <h2>
              {c.as_of} · v{c.version}
            </h2>
            <strong>
              {c.covered < c.item_count && t.partial}{" "}
              {amount(c.total, c.target)} · {c.covered}/{c.item_count}
            </strong>
            {c.items.map((x, i) => (
              <p key={i}>
                {x.name} · {t[x.source]} {x.valued}{" "}
                {x.amount === null ? (
                  t.unknown
                ) : (
                  <>
                    {amount(x.amount, x.currency)} →{" "}
                    {x.converted === null
                      ? t.missing
                      : amount(x.converted, c.target)}
                  </>
                )}{" "}
                {x.quoted} {!hidden && x.rate} {x.stale && t.stale}
              </p>
            ))}
          </article>
        )}
      </div>
      <div className="columns">
        <div className="sheet">
          <h2>{t.manual}</h2>
          <p>{t.hint}</p>
          <Submit action="manual" label={t.save}>
            <Field name="name" label={t.name} required />
            <label>
              {t.nature}
              <select name="nature">
                <option value="asset">{t.asset}</option>
                <option value="liability">{t.liability}</option>
              </select>
            </label>
            {date}
            {currency("currency")}
            <Field
              name="amount"
              inputMode="decimal"
              label={t.amount}
              required
            />
          </Submit>
        </div>
        <div className="sheet">
          <Submit action="rate" label={t.fx}>
            {date}
            {currency("currency")}
            {currency("target")}
            <Field label={t.rate} name="rate" inputMode="decimal" required />
          </Submit>
        </div>
      </div>
      <section className="sheet">
        <h2>{t.history}</h2>
        {history.map((x) => (
          <p key={x.as_of}>
            <a href={"?date=" + x.as_of}>{x.as_of}</a>{" "}
            {amount(x.total, x.target)} {x.covered < x.item_count && t.partial}
            {!hidden && x.target === c?.target && (
              <span
                aria-hidden
                style={{
                  display: "block",
                  height: 8,
                  background: x.total.startsWith("-") ? "#d87550" : "#079b90",
                  width: String((abs(x.total) * 100n) / peak) + "%",
                }}
              />
            )}
          </p>
        ))}
      </section>
    </div>
  );
}
export default function Networth(props: Props) {
  return (
    <AppLayout lang={props.lang} capabilities={enabled}>
      <Worth {...props} />
    </AppLayout>
  );
}
