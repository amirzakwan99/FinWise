import { useContext, type ReactNode } from "react";
import { Preferences } from "../layouts/ui";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Field, Amount, Notice, type Lang } from "../layouts/ui";
import { Submit, Options, type Choice } from "../features/module";
const labels = {
  en: {
    title: "Reconciliation",
    create: "Start statement",
    account: "Account",
    from: "Opening date",
    to: "Closing date",
    opening: "Opening balance",
    closing: "Closing balance",
    history: "Statements",
    difference: "Difference",
    review: "Reversal requires review",
    final: "Finalize",
    reopen: "Reopen",
    clear: "Clear",
    unclear: "Unclear",
    adjust: "Post adjustment",
    category: "Adjustment category",
    imported: "Imported",
    conflict: "Check dates, review reversals and confirm the difference.",
    next: "Next",
    prev: "Previous",
    closed: "Closed",
    hint: "Enter liabilities as positive amounts owed. Dates include both days.",
  },
  ms: {
    title: "Penyelarasan",
    create: "Mulakan penyata",
    account: "Akaun",
    from: "Tarikh mula",
    to: "Tarikh akhir",
    opening: "Baki awal",
    closing: "Baki akhir",
    history: "Penyata",
    difference: "Perbezaan",
    review: "Pembalikan perlu disemak",
    final: "Muktamadkan",
    reopen: "Buka semula",
    clear: "Padankan",
    unclear: "Nyahpadan",
    adjust: "Catat pelarasan",
    category: "Kategori pelarasan",
    imported: "Diimport",
    conflict: "Semak tarikh, pembalikan dan perbezaan.",
    next: "Seterusnya",
    prev: "Sebelum",
    closed: "Ditutup",
    hint: "Masukkan hutang sebagai nilai positif. Kedua-dua tarikh disertakan.",
  },
};
function Visible({ children }: { children: ReactNode }) {
  const { hidden, lang } = useContext(Preferences);
  return hidden ? (
    <small>
      {lang === "ms"
        ? "Paparkan amaun untuk meneruskan"
        : "Show amounts to continue"}
    </small>
  ) : (
    children
  );
}
type Statement = {
  id: string;
  name: string;
  currency: string;
  opening: string;
  closing: string;
  start_date: string;
  end_date: string;
  review: boolean;
  superseded: boolean;
  closed_at: string | null;
  discrepancy: string;
};
type Props = {
  lang: Lang;
  currencies: Record<string, number>;
  accounts: Choice[];
  categories: Choice[];
  today: string;
  history: Statement[];
  s?: Statement;
  items?: {
    data: {
      entry_id: string;
      effective_date: string;
      amount: string;
      note: string;
      cleared: boolean;
      imported?: boolean;
    }[];
    next_page_url?: string;
    prev_page_url?: string;
  };
};
export default function Reconcile({
  lang,
  currencies,
  accounts,
  categories,
  today,
  history,
  s,
  items,
}: Props) {
  const t = labels[lang];
  const amount = (minor: string, currency: string) => (
    <Amount minor={minor} currency={currency} digits={currencies[currency]} />
  );
  return (
    <AppLayout capabilities={enabled} lang={lang}>
      <div className="book">
        <h1>{t.title}</h1>
        <div className="columns">
          <div>
            <div className="sheet">
              <p>{t.hint}</p>
              <Submit
                action="create"
                redirect="/reconcile"
                label={t.create}
                conflict={t.conflict}
              >
                <label>
                  {t.account}
                  <select name="account_id" required>
                    <Options items={accounts} />
                  </select>
                </label>
                <Field
                  label={t.from}
                  name="start_date"
                  type="date"
                  required
                  defaultValue={today}
                />
                <Field
                  label={t.to}
                  name="end_date"
                  type="date"
                  required
                  defaultValue={today}
                />
                <Field
                  label={t.opening}
                  name="opening"
                  inputMode="decimal"
                  required
                />
                <Field
                  label={t.closing}
                  name="closing"
                  inputMode="decimal"
                  required
                />
              </Submit>
            </div>
            <h2>{t.history}</h2>
            {history.map((r) => (
              <a
                className="entry"
                key={r.id}
                href={"/reconcile?session=" + r.id}
              >
                {r.name} · {r.end_date} {r.closed_at && t.closed}{" "}
                {r.review && t.review}
                {amount(r.closing, r.currency)}
              </a>
            ))}
          </div>
          {!s ? (
            <Notice state="empty" />
          ) : (
            <section className="sheet">
              <h2>{s.name}</h2>
              <p>
                {s.start_date} – {s.end_date}
              </p>
              {(["opening", "closing", "difference"] as const).map((k) => (
                <div className="entry" key={k}>
                  {t[k]}
                  {amount(
                    k === "difference" ? s.discrepancy : s[k],
                    s.currency,
                  )}
                </div>
              ))}
              {s.review && <p role="alert">{t.review}</p>}
              {items?.data.map((r) => (
                <div className="entry" key={r.entry_id}>
                  <span>
                    {r.effective_date} · {r.note} {r.imported && t.imported}
                  </span>
                  {amount(r.amount, s.currency)}
                  {s.closed_at ? (
                    r.cleared ? (
                      "✓"
                    ) : (
                      "—"
                    )
                  ) : (
                    <Submit
                      action={r.cleared ? "unclear" : "clear"}
                      id={s.id}
                      label={r.cleared ? t.unclear : t.clear}
                    >
                      <input type="hidden" name="entry_id" value={r.entry_id} />
                    </Submit>
                  )}
                </div>
              ))}
              <div className="tabs">
                {items?.prev_page_url && (
                  <a href={items.prev_page_url}>{t.prev}</a>
                )}
                {items?.next_page_url && (
                  <a href={items.next_page_url}>{t.next}</a>
                )}
              </div>
              {s.closed_at ? (
                <>
                  <strong>
                    {t.closed} · {s.closed_at.slice(0, 10)}
                  </strong>
                  {!s.superseded && (
                    <Submit
                      action="reopen"
                      id={s.id}
                      redirect="/reconcile"
                      label={t.reopen}
                      confirmText={t.reopen + "?"}
                    />
                  )}
                </>
              ) : (
                !s.review && (
                  <Visible>
                    {s.discrepancy === "0" ? (
                      <Submit
                        action="finalize"
                        id={s.id}
                        label={t.final}
                        confirmText={t.final + "?"}
                      />
                    ) : (
                      <Submit
                        action="adjust"
                        id={s.id}
                        label={t.adjust}
                        confirmText={t.adjust + "?"}
                      >
                        <input
                          type="hidden"
                          name="approved"
                          value={s.discrepancy}
                        />
                        <label>
                          {t.category}
                          <select name="category_id" required>
                            <Options items={categories} />
                          </select>
                        </label>
                      </Submit>
                    )}
                  </Visible>
                )
              )}
            </section>
          )}
        </div>
      </div>
    </AppLayout>
  );
}
