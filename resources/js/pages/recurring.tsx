import { useState, useContext } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, Preferences, Notice, type Lang } from "../layouts/ui";
import { Options, Submit, type Choice } from "../features/module";
const copy = {
  en: {
    title: "Recurring transactions",
    new: "New schedule",
    name: "Name",
    type: "Type",
    income: "Income",
    expense: "Expense",
    frequency: "Repeat",
    daily: "Daily",
    weekly: "Weekly",
    monthly: "Monthly",
    yearly: "Yearly",
    date: "First date",
    account: "Account",
    category: "Category",
    amount: "Amount",
    automatic: "Post automatically, including missed dates",
    save: "Save schedule",
    pause: "Pause",
    resume: "Resume and catch up",
    edit: "Edit future dates",
    preview: "Next dates",
    due: "Occurrences",
    pending: "Awaiting confirmation",
    posted: "Posted",
    failed: "Posting failed. Check the account and category.",
    skipped: "Skipped",
    confirm: "Confirm",
    skip: "Skip",
    retry: "Retry",
    manual: "Manual confirmation",
    conflict: "Resume and process due dates first. Choose a future start date.",
    close: "Cancel",
    next: "Next",
    prev: "Previous",
    setup: "Create an account and category first",
  },
  ms: {
    title: "Transaksi berulang",
    new: "Jadual baharu",
    name: "Nama",
    type: "Jenis",
    income: "Pendapatan",
    expense: "Perbelanjaan",
    frequency: "Ulang",
    daily: "Harian",
    weekly: "Mingguan",
    monthly: "Bulanan",
    yearly: "Tahunan",
    date: "Tarikh pertama",
    account: "Akaun",
    category: "Kategori",
    amount: "Amaun",
    automatic: "Catat secara automatik termasuk tarikh terlepas",
    save: "Simpan jadual",
    pause: "Jeda",
    resume: "Sambung termasuk tarikh terlepas",
    edit: "Sunting tarikh akan datang",
    preview: "Tarikh seterusnya",
    due: "Kejadian",
    pending: "Menunggu pengesahan",
    posted: "Dicatat",
    failed: "Gagal. Semak akaun dan kategori.",
    skipped: "Dilangkau",
    confirm: "Sahkan",
    skip: "Langkau",
    retry: "Cuba lagi",
    manual: "Pengesahan manual",
    conflict: "Proses tarikh tertunggak dahulu. Pilih tarikh mula akan datang.",
    close: "Batal",
    next: "Seterusnya",
    prev: "Sebelum",
    setup: "Cipta akaun dan kategori dahulu",
  },
};
type Template = {
  id: string;
  name: string;
  kind: "income" | "expense";
  frequency: "daily" | "weekly" | "monthly" | "yearly";
  next_date: string;
  account_id: string;
  category_id: string;
  automatic: boolean;
  paused: boolean;
  currency: string;
  amount_minor: string;
  preview: string[];
};
type Occurrence = {
  id: string;
  schedule_id: string;
  scheduled_date: string;
  name: string;
  status: "posted" | "pending" | "failed" | "skipped";
  amount: string;
  currency: string;
  kind: Template["kind"];
};
type Props = {
  lang: Lang;
  templates: Template[];
  items: { data: Occurrence[]; next_page_url?: string; prev_page_url?: string };
  accounts: Choice[];
  categories: Choice[];
  currencies: Record<string, number>;
  today: string;
};
function Editor({
  lang,
  templates,
  items,
  accounts,
  categories,
  currencies,
  today,
}: Props) {
  const t = copy[lang];
  const { hidden } = useContext(Preferences);
  const [edit, set] = useState<Template>();
  const [account, select] = useState(accounts[0]?.id);
  const currency = accounts.find((a) => a.id === account)?.currency;
  const value = edit?.amount_minor.padStart(
    (currencies[edit.currency] ?? 0) + 1,
    "0",
  );
  const digits = edit ? currencies[edit.currency] : 0;
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <div className="columns">
        <div className="sheet" id="editor" key={edit?.id ?? "new"}>
          <h2>{edit ? t.edit : t.new}</h2>
          {currency && categories.length ? (
            <Submit
              label={t.save}
              action={edit ? "edit" : "create"}
              id={edit?.id}
              conflict={t.conflict}
            >
              <Field
                label={t.name}
                name="name"
                defaultValue={edit?.name}
                required
                maxLength={80}
              />
              <label>
                {t.type}
                <select name="kind" defaultValue={edit?.kind}>
                  {(["expense", "income"] as const).map((k) => (
                    <option key={k} value={k}>
                      {t[k]}
                    </option>
                  ))}
                </select>
              </label>
              <label>
                {t.account}
                <select
                  name="account_id"
                  value={account}
                  onChange={(e) => select(e.target.value)}
                >
                  <Options items={accounts} />
                </select>
              </label>
              <input type="hidden" name="currency" value={currency} />
              <Field
                name="amount"
                label={t.amount + " · " + currency}
                inputMode="decimal"
                required
                type={hidden ? "password" : "text"}
                defaultValue={
                  value && !hidden
                    ? digits
                      ? value.slice(0, -digits) + "." + value.slice(-digits)
                      : value
                    : ""
                }
              />
              <label>
                {t.category}
                <select
                  required
                  name="category_id"
                  defaultValue={edit?.category_id}
                >
                  <Options items={categories} />
                </select>
              </label>
              <label>
                {t.frequency}
                <select
                  name="frequency"
                  defaultValue={edit?.frequency ?? "monthly"}
                >
                  {(["daily", "weekly", "monthly", "yearly"] as const).map(
                    (k) => (
                      <option key={k} value={k}>
                        {t[k]}
                      </option>
                    ),
                  )}
                </select>
              </label>
              <Field
                name="anchor"
                type="date"
                label={t.date}
                required
                defaultValue={edit?.next_date ?? today}
              />
              <label>
                {t.automatic}
                <input
                  type="checkbox"
                  name="automatic"
                  value="1"
                  defaultChecked={edit?.automatic}
                />
              </label>
            </Submit>
          ) : (
            <a className="action" href="/accounts">
              {t.setup}
            </a>
          )}
          {edit && (
            <button
              className="text-link"
              onClick={() => {
                set(undefined);
                select(accounts[0]?.id);
              }}
            >
              {t.close}
            </button>
          )}
        </div>
        <div>
          {!templates.length && <Notice state="empty" />}
          {templates.map((r) => (
            <article key={r.id} className="sheet">
              <h2>{r.name}</h2>
              {t[r.kind]} ·{" "}
              <Amount
                minor={r.amount_minor}
                digits={currencies[r.currency]}
                currency={r.currency}
              />
              <p>
                {t[r.frequency]} · {r.automatic ? t.automatic : t.manual}
              </p>
              <p>
                {t.preview} · {r.preview.join(" · ")}
              </p>
              <div className="tabs">
                <Submit
                  action={r.paused ? "resume" : "pause"}
                  id={r.id}
                  label={r.paused ? t.resume : t.pause}
                />
                <a
                  href="#editor"
                  onClick={() => {
                    set(r);
                    select(r.account_id);
                  }}
                >
                  {t.edit}
                </a>
              </div>
            </article>
          ))}
          <h2>{t.due}</h2>
          {items.data.map((r) => (
            <article key={r.id} className="sheet">
              <strong>
                {r.name} · {r.scheduled_date}
              </strong>
              <p>
                {t[r.kind]} · {hidden ? "••••" : r.currency + " " + r.amount}
              </p>
              <p>{t[r.status]}</p>
              {["pending", "failed"].includes(r.status) && (
                <div className="tabs">
                  {!templates.find((x) => x.id === r.schedule_id)?.paused && (
                    <Submit
                      action="confirm"
                      id={r.id}
                      label={r.status === "failed" ? t.retry : t.confirm}
                    />
                  )}
                  <Submit
                    action="skip"
                    id={r.id}
                    label={t.skip}
                    confirmText={t.skip + "?"}
                  />
                </div>
              )}
            </article>
          ))}
          <div className="tabs">
            {items.prev_page_url && <a href={items.prev_page_url}>{t.prev}</a>}
            {items.next_page_url && <a href={items.next_page_url}>{t.next}</a>}
          </div>
        </div>
      </div>
    </div>
  );
}
export default function Recurring(props: Props) {
  return (
    <AppLayout capabilities={enabled} lang={props.lang}>
      <Editor {...props} />
    </AppLayout>
  );
}
