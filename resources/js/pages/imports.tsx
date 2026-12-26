import { useState, useContext } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, Preferences, Notice, type Lang } from "../layouts/ui";
import { Options, Submit, type Choice } from "../features/module";
const labels = {
  en: {
    title: "CSV imports",
    account: "Account",
    category: "Category",
    file: "CSV file · 900 KiB maximum",
    template: "Save mapping as",
    mapping: "Column mapping",
    date: "Date",
    amount: "Signed amount",
    currency: "Currency",
    note: "Description",
    source: "Source ID",
    format: "Date format",
    hint: "Enter exact header names. Negative amounts are expenses. Positive amounts are income. Optional description and source ID may be blank.",
    preview: "Preview",
    batch: "Batch",
    view: "Refresh",
    ready: "Ready",
    queued: "Queued",
    invalid: "Invalid",
    failed: "Failed",
    review: "Review",
    posted: "Posted",
    undone: "Reversed",
    commit: "Post all ready rows",
    accept: "Accept this row",
    retry: "Retry",
    undo: "Reverse",
    duplicate: "Possible duplicate",
    dateReview: "Ambiguous date",
    both: "Ambiguous date and possible duplicate",
    columns: "Invalid columns",
    posting: "Check account and category",
    next: "Next",
    prev: "Previous",
    confirm: "Confirm posting to this account?",
    setup: "Create an account",
  },
  ms: {
    title: "Import CSV",
    account: "Akaun",
    category: "Kategori",
    file: "Fail CSV · maksimum 900 KiB",
    template: "Simpan pemetaan sebagai",
    mapping: "Pemetaan lajur",
    date: "Tarikh",
    amount: "Amaun bertanda",
    currency: "Mata wang",
    note: "Keterangan",
    source: "ID sumber",
    format: "Format tarikh",
    hint: "Masukkan nama tajuk tepat. Amaun negatif ialah belanja dan positif ialah pendapatan. Keterangan dan ID sumber boleh dikosongkan.",
    preview: "Pratonton",
    batch: "Kumpulan",
    view: "Muat semula",
    ready: "Sedia",
    queued: "Dalam baris gilir",
    invalid: "Tidak sah",
    failed: "Gagal",
    review: "Semak",
    posted: "Dicatat",
    undone: "Dibalikkan",
    commit: "Catat semua baris sedia",
    accept: "Terima baris ini",
    retry: "Cuba lagi",
    undo: "Balikkan",
    duplicate: "Mungkin pendua",
    dateReview: "Tarikh tidak jelas",
    both: "Tarikh tidak jelas dan mungkin pendua",
    columns: "Lajur tidak sah",
    posting: "Semak akaun dan kategori",
    next: "Seterusnya",
    prev: "Sebelum",
    confirm: "Sahkan catatan ke akaun ini?",
    setup: "Cipta akaun",
  },
};
type Key = keyof typeof labels.en;
type Row = {
  id: string;
  line: number;
  effective_date: string;
  amount_minor?: string;
  note: string;
  status: Key;
  issue?: Key;
};
type Props = {
  lang: Lang;
  today: string;
  accounts: Choice[];
  categories: Choice[];
  templates: { name: string; mapping: string }[];
  batches: {
    id: string;
    created_at: string;
    currency: string;
    account_id: string;
    category_id: string;
  }[];
  batch: string;
  rows: { data: Row[]; next_page_url?: string; prev_page_url?: string };
  counts: Partial<Record<Key, number>>;
  currencies: Record<string, number>;
};
function Content({
  lang,
  accounts,
  categories,
  templates,
  batches,
  batch,
  rows,
  counts,
  currencies,
}: Props) {
  const t = labels[lang];
  const { hidden } = useContext(Preferences);
  const [template, set] = useState("");
  const selected = templates.find((x) => x.name === template);
  const mapping: Record<string, string> = selected
    ? JSON.parse(selected.mapping)
    : { date: "Date", amount: "Amount", currency: "Currency", format: "Y-m-d" };
  const b = batches.find((x) => x.id === batch);
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <div className="columns">
        <div className="sheet">
          {accounts.length ? (
            <Submit action="preview" label={t.preview} redirect="/imports">
              <Field
                type="file"
                name="file"
                label={t.file}
                accept=".txt,.csv"
                required
              />
              <label>
                {t.account}
                <select required name="account_id">
                  <Options items={accounts} />
                </select>
              </label>
              <label>
                {t.category}
                <select required name="category_id">
                  <Options items={categories} />
                </select>
              </label>
              <label>
                {t.mapping}
                <select value={template} onChange={(e) => set(e.target.value)}>
                  <option value="">CSV</option>
                  {templates.map((x) => (
                    <option key={x.name}>{x.name}</option>
                  ))}
                </select>
              </label>
              <small>{t.hint}</small>
              <div key={template}>
                {(
                  ["date", "amount", "currency", "note", "source"] as const
                ).map((k) => (
                  <Field
                    key={k}
                    name={k}
                    label={t[k]}
                    defaultValue={mapping[k] ?? ""}
                    required={!["source", "note"].includes(k)}
                  />
                ))}
                <label>
                  {t.format}
                  <select name="format" defaultValue={mapping.format}>
                    <option value="Y-m-d">YYYY-MM-DD</option>
                    <option value="d/m/Y">DD/MM/YYYY</option>
                    <option value="m/d/Y">MM/DD/YYYY</option>
                  </select>
                </label>
              </div>
              <Field name="template" label={t.template} />
            </Submit>
          ) : (
            <a href="/accounts" className="action">
              {t.setup}
            </a>
          )}
        </div>
        <div>
          {!b ? (
            <Notice state="empty" />
          ) : (
            <>
              <form>
                <label>
                  {t.batch}
                  <select name="batch" defaultValue={batch}>
                    {batches.map((x) => (
                      <option key={x.id} value={x.id}>
                        {x.created_at.slice(0, 16)} · {x.id.slice(0, 8)}
                      </option>
                    ))}
                  </select>
                </label>
                <button className="action">{t.view}</button>
              </form>
              <p>
                {accounts.find((a) => a.id === b.account_id)?.name} ·{" "}
                {b.currency} ·{" "}
                {categories.find((c) => c.id === b.category_id)?.name}
              </p>
              {Object.entries(counts).map(([k, v]) => (
                <span key={k}>
                  {t[k as Key]} {v} ·{" "}
                </span>
              ))}
              {!!counts.ready && (
                <Submit
                  action="commit"
                  id={batch}
                  label={t.commit}
                  confirmText={t.confirm}
                />
              )}
              {rows.data.map((r) => (
                <article className="sheet" key={r.id}>
                  <strong>
                    #{r.line} · {t[r.status]}
                  </strong>
                  {r.issue && <p>{t[r.issue]}</p>}
                  <p>
                    {r.effective_date} {hidden ? "" : r.note}
                  </p>
                  {r.amount_minor && (
                    <Amount
                      minor={r.amount_minor}
                      currency={b.currency}
                      digits={currencies[b.currency]}
                    />
                  )}
                  {r.status === "review" && (
                    <Submit
                      action="accept"
                      id={r.id}
                      label={t.accept}
                      confirmText={t.confirm}
                    />
                  )}
                  {r.status === "posted" && (
                    <Submit
                      action="undo"
                      id={r.id}
                      label={t.undo}
                      confirmText={t.undo + "?"}
                    />
                  )}
                  {["queued", "failed"].includes(r.status) && (
                    <Submit action="retry" id={r.id} label={t.retry} />
                  )}
                </article>
              ))}
              <div className="tabs">
                {rows.prev_page_url && (
                  <a href={rows.prev_page_url}>{t.prev}</a>
                )}
                {rows.next_page_url && (
                  <a href={rows.next_page_url}>{t.next}</a>
                )}
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
export default function Imports(props: Props) {
  return (
    <AppLayout capabilities={enabled} lang={props.lang}>
      <Content {...props} />
    </AppLayout>
  );
}
