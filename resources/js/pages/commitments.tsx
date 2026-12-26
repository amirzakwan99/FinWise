import { useState, useContext } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, Preferences, Notice, type Lang } from "../layouts/ui";
import { decimal } from "../features/module";
import { Options, Submit, type Choice } from "../features/module";
const labels = {
  en: {
    title: "Commitments",
    name: "Bill name",
    kind: "Type",
    rent: "Rent",
    utility: "Utilities",
    subscription: "Subscription",
    insurance: "Insurance",
    installment: "Installment",
    date: "Due date",
    amount: "Amount",
    currency: "Currency",
    create: "Plan bill",
    paid: "Paid",
    overdue: "Overdue",
    upcoming: "Upcoming",
    canceled: "Canceled",
    remaining: "Outstanding",
    cancel: "Cancel bill",
    pay: "Record payment",
    source: "Payment source",
    new: "Post a new expense",
    account: "Account",
    category: "Category",
    when: "Payment date",
    link: "Use existing expense",
    duplicate: "Check the unpaid balance and unallocated expense amount.",
    recurring: "Recurring",
    next: "Next",
    prev: "Previous",
    planned: "Planned",
  },
  ms: {
    title: "Komitmen",
    name: "Nama bil",
    kind: "Jenis",
    rent: "Sewa",
    utility: "Utiliti",
    subscription: "Langganan",
    insurance: "Insurans",
    installment: "Ansuran",
    date: "Tarikh akhir",
    amount: "Amaun",
    currency: "Mata wang",
    create: "Rancang bil",
    paid: "Dibayar",
    overdue: "Tertunggak",
    upcoming: "Akan datang",
    canceled: "Dibatalkan",
    remaining: "Belum dibayar",
    cancel: "Batalkan bil",
    pay: "Rekod bayaran",
    source: "Sumber bayaran",
    new: "Catat belanja baharu",
    account: "Akaun",
    category: "Kategori",
    when: "Tarikh bayaran",
    link: "Guna belanja sedia ada",
    duplicate: "Semak baki bil dan amaun belanja yang belum diperuntukkan.",
    recurring: "Berulang",
    next: "Seterusnya",
    prev: "Sebelum",
    planned: "Dirancang",
  },
};
const kinds = [
  "rent",
  "utility",
  "subscription",
  "insurance",
  "installment",
] as const;
type Bill = {
  id: string;
  name: string;
  due_date: string;
  kind: (typeof kinds)[number];
  currency: string;
  amount_minor: string;
  paid: string;
  remaining: string;
  status: "upcoming" | "overdue" | "canceled" | "paid";
};
type Props = {
  lang: Lang;
  today: string;
  currencies: Record<string, number>;
  items: { data: Bill[]; next_page_url?: string; prev_page_url?: string };
  summary: { currency: string; planned: string; outstanding: string }[];
  accounts: Choice[];
  categories: Choice[];
  entries: {
    id: string;
    currency: string;
    effective_date: string;
    note: string;
    recurring?: boolean;
    unused: string;
  }[];
};
function Payment({ bill, props }: { bill: Bill; props: Props }) {
  const [entry, set] = useState("");
  const { hidden } = useContext(Preferences);
  const t = labels[props.lang];
  return (
    <details>
      <summary>{t.pay}</summary>
      <Submit action="pay" id={bill.id} label={t.pay} conflict={t.duplicate}>
        <label>
          {t.source}
          <select
            name="entry_id"
            value={entry}
            onChange={(e) => set(e.target.value)}
          >
            <option value="">{t.new}</option>
            {props.entries
              .filter((e) => e.currency === bill.currency)
              .map((e) => (
                <option key={e.id} value={e.id}>
                  {e.recurring ? t.recurring : t.link} · {e.effective_date}{" "}
                  {e.note} · {e.id.slice(0, 8)}{" "}
                  {hidden
                    ? ""
                    : e.currency +
                      " " +
                      decimal(e.unused, props.currencies[e.currency])}
                </option>
              ))}
          </select>
        </label>
        <Field
          name="amount"
          inputMode="decimal"
          label={t.amount + " · " + bill.currency}
          required
        />
        {!entry && (
          <>
            <label>
              {t.account}
              <select name="account_id" required>
                <Options
                  items={props.accounts.filter(
                    (a) => a.currency === bill.currency,
                  )}
                />
              </select>
            </label>
            <label>
              {t.category}
              <select name="category_id" required>
                <Options items={props.categories} />
              </select>
            </label>
            <Field
              name="date"
              label={t.when}
              type="date"
              required
              defaultValue={props.today}
            />
          </>
        )}
      </Submit>
    </details>
  );
}
export default function Commitments(props: Props) {
  const { lang, items, summary, currencies, today } = props;
  const t = labels[lang];
  const amount = (minor: string, currency: string) => (
    <Amount minor={minor} currency={currency} digits={currencies[currency]} />
  );
  return (
    <AppLayout lang={lang} capabilities={enabled}>
      <div className="book">
        <h1>{t.title}</h1>
        <div className="metrics">
          {summary.map((s) => (
            <div key={s.currency} className="sheet">
              {t.planned} {amount(s.planned, s.currency)}
              <strong>
                {t.remaining} {amount(s.outstanding, s.currency)}
              </strong>
            </div>
          ))}
        </div>
        <div className="columns">
          <div className="sheet">
            <h2>{t.create}</h2>
            <Submit action="create" label={t.create}>
              <Field name="name" label={t.name} required maxLength={80} />
              <label>
                {t.kind}
                <select name="kind">
                  {kinds.map((k) => (
                    <option value={k} key={k}>
                      {t[k]}
                    </option>
                  ))}
                </select>
              </label>
              <Field
                name="due_date"
                label={t.date}
                type="date"
                defaultValue={today}
                required
              />
              <label>
                {t.currency}
                <select name="currency" defaultValue="MYR">
                  {Object.keys(currencies).map((c) => (
                    <option key={c}>{c}</option>
                  ))}
                </select>
              </label>
              <Field
                name="amount"
                inputMode="decimal"
                label={t.amount}
                required
              />
            </Submit>
          </div>
          <div>
            {!items.data.length && <Notice state="empty" />}
            {items.data.map((b) => (
              <article key={b.id} className="sheet">
                <p className="eyebrow">
                  <time>{b.due_date}</time> · {t[b.status]}
                </p>
                <h2>{b.name}</h2>
                <div className="entry">
                  {t[b.kind]}
                  {amount(b.amount_minor, b.currency)}
                </div>
                <div className="entry">
                  {t.paid}
                  {amount(b.paid, b.currency)}
                </div>
                {["upcoming", "overdue"].includes(b.status) && (
                  <>
                    <div className="entry">
                      {t.remaining}
                      {amount(b.remaining, b.currency)}
                    </div>
                    <Payment bill={b} props={props} />
                    <Submit
                      action="cancel"
                      id={b.id}
                      label={t.cancel}
                      confirmText={t.cancel + "?"}
                    />
                  </>
                )}
              </article>
            ))}
            <div className="tabs">
              {items.prev_page_url && (
                <a href={items.prev_page_url}>{t.prev}</a>
              )}
              {items.next_page_url && (
                <a href={items.next_page_url}>{t.next}</a>
              )}
            </div>
          </div>
        </div>
      </div>
    </AppLayout>
  );
}
