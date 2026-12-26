import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, type Lang } from "../layouts/ui";
import { Options, Submit, type Choice } from "../features/module";
type Props = {
  lang: Lang;
  today: string;
  currencies: Record<string, number>;
  accounts: (Choice & { nature: string })[];
  categories: Choice[];
  bills: Choice[];
  loans: (Choice & {
    account_id: string;
    currency: string;
    rate: number;
    months: number;
    principal: string;
    outstanding: string;
  })[];
  id: string;
  plan: {
    number: number;
    id: string;
    due_date: string;
    amount: string;
    interest: string;
    manual: boolean;
  }[];
  payments: {
    data: {
      effective_date: string;
      entry_id: string;
      principal: string;
      interest: string;
      fee: string;
      reversed: boolean;
    }[];
    next_page_url: string | null;
    prev_page_url: string | null;
  };
};
export default function Debts({
  lang,
  today,
  currencies,
  accounts,
  categories,
  bills,
  loans,
  id,
  plan,
  payments,
}: Props) {
  const t =
    lang === "en"
      ? {
          title: "Loans",
          open: "Open loan",
          source: "Unused liability",
          principal: "Principal",
          rate: "Fixed annual rate in basis points (100 = 1%)",
          months: "Months",
          date: "Date",
          due: "First due date",
          out: "Outstanding",
          pay: "Record payment",
          cash: "Pay from",
          interest: "Interest",
          fee: "Fee",
          category: "Expense category",
          bill: "Apply to bill",
          history: "Payments",
          reverse: "Reversed",
          schedule: "Estimated schedule · check lender statement",
          end: "Projected final date",
          edit: "Override installment",
          total: "Total",
          manual: "Manual",
          prev: "Previous",
          next: "Next",
        }
      : {
          title: "Pinjaman",
          open: "Buka pinjaman",
          source: "Liabiliti baharu",
          principal: "Prinsipal",
          rate: "Kadar tetap tahunan dalam mata asas (100 = 1%)",
          months: "Bulan",
          date: "Tarikh",
          due: "Tarikh ansuran pertama",
          out: "Baki",
          pay: "Rekod bayaran",
          cash: "Bayar daripada",
          interest: "Faedah",
          fee: "Fi",
          category: "Kategori belanja",
          bill: "Padankan bil",
          history: "Bayaran",
          reverse: "Diterbalikkan",
          schedule: "Jadual anggaran · semak penyata pemberi pinjaman",
          end: "Anggaran tarikh akhir",
          edit: "Ubah ansuran",
          total: "Jumlah",
          manual: "Manual",
          prev: "Sebelumnya",
          next: "Seterusnya",
        };
  const l = loans.find((x) => x.id === id);
  const amount = (v: string) =>
    l && (
      <Amount minor={v} currency={l.currency} digits={currencies[l.currency]} />
    );
  return (
    <AppLayout lang={lang} capabilities={enabled}>
      <div className="book">
        <h1>{t.title}</h1>
        <nav className="tabs">
          {loans.map((x) => (
            <a key={x.id} href={"?loan=" + x.id}>
              {x.name}
            </a>
          ))}
        </nav>
        <div className="columns">
          <div className="sheet">
            <Submit action="create" label={t.open} redirect="/debts">
              <label>
                {t.source}
                <select name="account_id" required>
                  <Options
                    items={accounts.filter(
                      (a) =>
                        a.nature === "liability" &&
                        !loans.some((x) => x.account_id === a.id),
                    )}
                  />
                </select>
              </label>
              <Field
                name="amount"
                label={t.principal}
                required
                inputMode="decimal"
              />
              <Field
                name="rate"
                type="number"
                min={0}
                max={10000}
                label={t.rate}
                defaultValue="0"
                required
              />
              <Field
                name="months"
                type="number"
                min={1}
                max={480}
                label={t.months}
                required
              />
              <Field
                name="date"
                label={t.date}
                type="date"
                defaultValue={today}
                required
              />
              <Field
                name="due"
                label={t.due}
                type="date"
                defaultValue={today}
                required
              />
            </Submit>
          </div>
          {l && (
            <article className="sheet">
              <h2>{l.name}</h2>
              {t.principal} {amount(l.principal)} · {l.months} {t.months} ·{" "}
              {l.rate / 100}%
              <h3>
                {t.out} {amount(l.outstanding)}
              </h3>
              <Submit action="pay" id={id} label={t.pay}>
                <label>
                  {t.cash}
                  <select name="account_id" required>
                    <Options
                      items={accounts.filter(
                        (a) =>
                          a.nature === "asset" && a.currency === l.currency,
                      )}
                    />
                  </select>
                </label>
                <Field
                  label={t.principal}
                  name="amount"
                  required
                  inputMode="decimal"
                />
                <Field label={t.interest} name="interest" inputMode="decimal" />
                <Field label={t.fee} name="fee" inputMode="decimal" />
                <label>
                  {t.category}
                  <select name="category_id" required>
                    <Options items={categories} />
                  </select>
                </label>
                {!!bills.length && (
                  <label>
                    {t.bill}
                    <select name="bill">
                      <option value="">—</option>
                      <Options
                        items={bills.filter((x) => x.currency === l.currency)}
                      />
                    </select>
                  </label>
                )}
                <Field
                  label={t.date}
                  name="date"
                  type="date"
                  required
                  defaultValue={today}
                />
              </Submit>
            </article>
          )}
        </div>
        {l && (
          <>
            <section className="sheet">
              <h2>{t.history}</h2>
              {payments.data.map((p) => (
                <p key={p.entry_id}>
                  <a href={"/transactions/" + p.entry_id}>{p.effective_date}</a>{" "}
                  {p.reversed && t.reverse} · {t.principal}{" "}
                  {amount(p.principal)} · {t.interest} {amount(p.interest)} ·{" "}
                  {t.fee} {amount(p.fee)}
                </p>
              ))}
              {payments.prev_page_url && (
                <a href={payments.prev_page_url}>{t.prev}</a>
              )}{" "}
              {payments.next_page_url && (
                <a href={payments.next_page_url}>{t.next}</a>
              )}
            </section>
            <section className="sheet">
              <h2>{t.schedule}</h2>
              <p>
                {t.end}{" "}
                {plan
                  .map((p) => p.due_date)
                  .sort()
                  .at(-1)}
              </p>
              {plan.map((p) => (
                <details key={p.id}>
                  <summary>
                    {p.number} · {p.due_date} · {amount(p.amount)} ·{" "}
                    {p.manual ? (
                      t.manual
                    ) : (
                      <>
                        {t.interest} {amount(p.interest)}
                      </>
                    )}
                  </summary>
                  <Submit action="override" id={id} label={t.edit}>
                    <input type="hidden" name="installment" value={p.id} />
                    <Field
                      name="date"
                      type="date"
                      label={t.date}
                      required
                      defaultValue={p.due_date}
                    />
                    <Field
                      name="amount"
                      label={t.total}
                      required
                      inputMode="decimal"
                    />
                  </Submit>
                </details>
              ))}
            </section>
          </>
        )}
      </div>
    </AppLayout>
  );
}
