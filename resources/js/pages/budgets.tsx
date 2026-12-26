import { useState, useContext, type FormEvent } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, Preferences, words, type Lang } from "../layouts/ui";
import { write } from "../features/request";

const messages = {
  en: {
    month: "Month",
    currency: "Currency",
    view: "View",
    create: "Set a limit",
    edit: "Edit",
    save: "Save limit",
    category: "Category",
    limit: "Monthly limit",
    carry: "Carry-forward",
    off: "None",
    refresh: "Take a new snapshot",
    keep: "Keep current snapshot",
    explain:
      "A snapshot adds unused funds from the previous month. Refresh it after changing earlier entries.",
    direct:
      "Each limit counts only spending posted directly to that category, less refunds.",
    available: "Available",
    used: "Used",
    left: "Remaining",
    over: "Over budget",
    reached: "Limit reached",
    archived: "Archived",
    empty: "No limits for this month and currency.",
    conflict: "This limit changed. Reload before editing.",
    invalid: "Enter a positive amount in the selected currency’s precision.",
    category_id: "Choose an active category.",
    overflow: "Carry-forward exceeds the supported amount.",
    all: "All active categories have limits.",
    snapshot: "Snapshot",
  },
  ms: {
    month: "Bulan",
    currency: "Mata wang",
    view: "Papar",
    create: "Tetapkan had",
    edit: "Sunting",
    save: "Simpan had",
    category: "Kategori",
    limit: "Had bulanan",
    carry: "Baki dibawa ke hadapan",
    off: "Tiada",
    refresh: "Ambil rekod baki baharu",
    keep: "Kekalkan rekod semasa",
    explain:
      "Rekod ini menambah baki belum digunakan dari bulan lalu. Kemas kini selepas mengubah catatan terdahulu.",
    direct:
      "Setiap had hanya mengira belanja yang dicatat terus pada kategori itu, selepas bayaran balik.",
    available: "Peruntukan",
    used: "Digunakan",
    left: "Baki",
    over: "Melebihi bajet",
    reached: "Had dicapai",
    archived: "Diarkibkan",
    empty: "Tiada had bagi bulan dan mata wang ini.",
    conflict: "Had telah berubah. Muat semula sebelum menyunting.",
    invalid: "Masukkan amaun positif mengikut ketepatan mata wang pilihan.",
    category_id: "Pilih kategori aktif.",
    overflow: "Baki dibawa melebihi amaun yang disokong.",
    all: "Semua kategori aktif mempunyai had.",
    snapshot: "Rekod baki",
  },
};
type Limit = {
  id: string;
  name: string;
  category_id: string;
  revision: number;
  limit_minor: string;
  carry_minor: string;
  used_minor: string;
  available_minor: string;
  remaining_minor: string;
  archived_at: string | null;
  snapshot_at: string | null;
  warning: "over" | "reached" | null;
};
type Props = {
  lang: Lang;
  month: string;
  currency: string;
  currencies: Record<string, number>;
  rows: Limit[];
  categories: { id: string; name: string }[];
};
export function decimal(minor: string, digits: number) {
  if (!digits) return minor;
  const padded = minor.padStart(digits + 1, "0");
  return padded.slice(0, -digits) + "." + padded.slice(-digits);
}
export function progress(used: string, available: string) {
  const percent = (BigInt(used) * 100n) / BigInt(available);
  return (percent < 0n ? 0n : percent > 100n ? 100n : percent).toString();
}
function Overview({
  lang,
  month,
  currency,
  currencies,
  rows,
  categories,
}: Props) {
  const t = { ...words[lang], ...messages[lang] };
  const { hidden } = useContext(Preferences);
  const digits = currencies[currency];
  const [edit, setEdit] = useState<Limit>();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const ids = new Set(rows.map((r) => r.category_id));
  const choices = categories.filter((c) => !ids.has(c.id));
  const amount = (minor: string) => (
    <Amount minor={minor} currency={currency} digits={digits} />
  );
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const data = new FormData(event.currentTarget);
    data.set("month", month);
    data.set("currency", currency);
    data.set("revision", String(edit?.revision ?? 0));
    if (edit) data.set("category_id", edit.category_id);
    setBusy(true);
    const result = await write("/budgets", "POST", data);
    if (result === null) {
      location.assign("/budgets?month=" + month + "&currency=" + currency);
      return;
    }
    setBusy(false);
    setError(result);
  }
  return (
    <div className="book budgets">
      <p className="eyebrow">
        {month} · {currency}
      </p>
      <h1>{t.budgets}</h1>
      <form className="search">
        <Field
          type="month"
          pattern="[1-9][0-9]{3}-(0[1-9]|1[0-2])"
          min="1000-01"
          max="9999-12"
          name="month"
          label={t.month}
          required
          defaultValue={month}
        />
        <label>
          {t.currency}
          <select name="currency" defaultValue={currency}>
            {Object.keys(currencies).map((c) => (
              <option key={c}>{c}</option>
            ))}
          </select>
        </label>
        <button className="action">{t.view}</button>
      </form>
      <p>{t.direct}</p>
      <div className="columns">
        {edit || choices.length ? (
          <form
            className="sheet"
            id="editor"
            key={edit?.id ?? "new"}
            onSubmit={submit}
            aria-busy={busy}
          >
            <h2>{edit ? edit.name : t.create}</h2>
            {!edit && (
              <label>
                {t.category}
                <select name="category_id" required>
                  {choices.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </label>
            )}
            <Field
              label={t.limit + " · " + currency}
              name="amount"
              inputMode="decimal"
              required
              maxLength={24}
              defaultValue={
                edit && !hidden ? decimal(edit.limit_minor, digits) : ""
              }
              type={hidden ? "password" : "text"}
              autoComplete="off"
              error={error === "amount" ? t.invalid : undefined}
            />
            <label>
              {t.carry}
              <select
                name="carry"
                defaultValue={edit?.snapshot_at ? "keep" : "off"}
              >
                <option value="off">{t.off}</option>
                {edit?.snapshot_at && <option value="keep">{t.keep}</option>}
                <option value="refresh">{t.refresh}</option>
              </select>
            </label>
            <small>{t.explain}</small>
            {error && error !== "amount" && (
              <p role="alert">
                {error === "carry"
                  ? t.overflow
                  : error === "conflict"
                    ? t.conflict
                    : error === "category_id"
                      ? t.category_id
                      : error === "offline"
                        ? t.offline
                        : error === "denied"
                          ? t.denied
                          : t.error}
              </p>
            )}
            <button className="action" disabled={busy}>
              {busy ? t.busy : t.save}
            </button>{" "}
            {edit && (
              <button
                type="button"
                className="text-link"
                onClick={() => {
                  setEdit(undefined);
                  setError("");
                }}
              >
                {t.close}
              </button>
            )}
          </form>
        ) : categories.length === 0 ? (
          <a href="/categories" className="action">
            {t.category}
          </a>
        ) : (
          <p>{t.all}</p>
        )}
        <div>
          {!rows.length && <p role="status">{t.empty}</p>}
          {rows.map((row) => (
            <article key={row.id} className="sheet" data-warning={row.warning}>
              <h2>{row.name}</h2>
              {row.warning && <strong role="status">{t[row.warning]}</strong>}
              <div className="entry">
                {t.used}
                {amount(row.used_minor)}
              </div>
              {!hidden && (
                <div className="usage" aria-hidden="true">
                  <div
                    style={{
                      width:
                        progress(row.used_minor, row.available_minor) + "%",
                    }}
                  />
                </div>
              )}
              <div className="entry">
                {t.limit}
                {amount(row.limit_minor)}
              </div>
              {row.snapshot_at && (
                <>
                  <div className="entry">
                    {t.carry}
                    {amount(row.carry_minor)}
                  </div>
                  <small>
                    {t.snapshot} · {row.snapshot_at.slice(0, 16)} UTC
                  </small>
                  <div className="entry">
                    {t.available}
                    {amount(row.available_minor)}
                  </div>
                </>
              )}
              <div className="entry">
                {t.left}
                {amount(row.remaining_minor)}
              </div>
              {row.archived_at ? (
                <small>{t.archived}</small>
              ) : (
                <a
                  className="text-link"
                  href="#editor"
                  onClick={() => {
                    setEdit(row);
                    setError("");
                  }}
                >
                  {t.edit}
                </a>
              )}
            </article>
          ))}
        </div>
      </div>
    </div>
  );
}
export default function Budgets(props: Props) {
  return (
    <AppLayout capabilities={enabled} lang={props.lang}>
      <Overview {...props} />
    </AppLayout>
  );
}
