import { useState, useContext } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, Preferences, Notice, type Lang } from "../layouts/ui";
import { Options, Submit, type Choice, decimal } from "../features/module";
const labels = {
  en: {
    title: "Savings goals",
    name: "Goal name",
    target: "Target",
    date: "Deadline",
    account: "Designated account",
    create: "Create goal",
    amount: "Amount",
    withdraw: "Release funds",
    allocate: "Allocate funds",
    link: "Link incoming transfer",
    history: "Allocation history",
    archive: "Archive",
    archived: "Archived",
    gap: "Account funding gap",
    monthly: "Required per month",
    remaining: "Remaining",
    allocated: "Allocated",
    reversed: "Reversed",
    setup: "Create an asset account",
    next: "Next",
    prev: "Previous",
    hint: "Allocating or releasing savings leaves the account balance unchanged.",
  },
  ms: {
    title: "Matlamat simpanan",
    name: "Nama matlamat",
    target: "Sasaran",
    date: "Tarikh akhir",
    account: "Akaun dipilih",
    create: "Cipta matlamat",
    amount: "Amaun",
    withdraw: "Lepaskan dana",
    allocate: "Peruntukkan dana",
    link: "Pautkan pindahan masuk",
    history: "Sejarah peruntukan",
    archive: "Arkibkan",
    archived: "Diarkibkan",
    gap: "Kekurangan dana akaun",
    monthly: "Diperlukan sebulan",
    remaining: "Baki",
    allocated: "Diperuntukkan",
    reversed: "Dibalikkan",
    setup: "Cipta akaun aset",
    next: "Seterusnya",
    prev: "Sebelum",
    hint: "Peruntukan atau pelepasan simpanan tidak mengubah baki akaun.",
  },
};
type Goal = {
  id: string;
  name: string;
  currency: string;
  account_id: string;
  target: string;
  allocated: string;
  remaining: string;
  monthly: string;
  deadline: string;
  gap: string;
  archived_at?: string;
};
type Props = {
  lang: Lang;
  accounts: Choice[];
  goals: Goal[];
  currencies: Record<string, number>;
  today: string;
  transfers: {
    account_id: string;
    entry_id: string;
    effective_date: string;
    amount: string;
  }[];
  history: {
    data: {
      name: string;
      amount: string;
      currency: string;
      created_at: string;
      reversed: boolean;
    }[];
    prev_page_url?: string;
    next_page_url?: string;
  };
};
function Content({
  lang,
  accounts,
  goals,
  currencies,
  today,
  transfers,
  history,
}: Props) {
  const t = labels[lang];
  const { hidden } = useContext(Preferences);
  const [id, set] = useState(accounts[0]?.id);
  const currency = accounts.find((a) => a.id === id)?.currency;
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <p>{t.hint}</p>
      <div className="columns">
        <div className="sheet">
          {currency ? (
            <Submit action="create" label={t.create}>
              <Field label={t.name} name="name" required maxLength={80} />
              <label>
                {t.account}
                <select
                  name="account_id"
                  value={id}
                  onChange={(e) => set(e.target.value)}
                >
                  <Options items={accounts} />
                </select>
              </label>
              <input type="hidden" name="currency" value={currency} />
              <Field
                label={t.target + " · " + currency}
                inputMode="decimal"
                name="amount"
                required
              />
              <Field
                label={t.date}
                name="deadline"
                type="date"
                defaultValue={today}
                required
              />
            </Submit>
          ) : (
            <a href="/accounts" className="action">
              {t.setup}
            </a>
          )}
        </div>
        <div>
          {!goals.length && <Notice state="empty" />}
          {goals.map((g) => {
            const eligible = transfers.filter(
              (x) => x.account_id === g.account_id,
            );
            return (
              <article className="sheet" key={g.id}>
                <p className="eyebrow">
                  {g.deadline} ·{" "}
                  {accounts.find((a) => a.id === g.account_id)?.name ??
                    t.archived}
                </p>
                <h2>{g.name}</h2>
                {(
                  [
                    "target",
                    "allocated",
                    "remaining",
                    "monthly",
                    "gap",
                  ] as const
                ).map((k) =>
                  k === "gap" && (g.gap === "0" || g.archived_at) ? null : (
                    <div className="entry" key={k}>
                      {t[k]}
                      <Amount
                        minor={g[k]}
                        currency={g.currency}
                        digits={currencies[g.currency]}
                      />
                    </div>
                  ),
                )}
                {!hidden && (
                  <div className="usage" aria-hidden="true">
                    <div
                      style={{
                        width:
                          (BigInt(g.allocated) < 0n
                            ? "0"
                            : g.remaining === "0"
                              ? "100"
                              : String(
                                  (BigInt(g.allocated) * 100n) /
                                    BigInt(g.target),
                                )) + "%",
                      }}
                    />
                  </div>
                )}
                {g.archived_at ? (
                  <strong>{t.archived}</strong>
                ) : (
                  <>
                    {(["allocate", "withdraw"] as const).map((k) => (
                      <details key={k}>
                        <summary>{t[k]}</summary>
                        <Submit action={k} id={g.id} label={t[k]}>
                          <Field
                            label={t.amount + " · " + g.currency}
                            name="amount"
                            inputMode="decimal"
                            required
                          />
                        </Submit>
                      </details>
                    ))}
                    {!!eligible.length && (
                      <Submit action="link" label={t.link} id={g.id}>
                        <label>
                          {t.link}
                          <select name="entry_id">
                            {eligible.map((x) => (
                              <option key={x.entry_id} value={x.entry_id}>
                                {x.effective_date} ·{" "}
                                {hidden
                                  ? "••••"
                                  : decimal(
                                      x.amount,
                                      currencies[g.currency],
                                    )}{" "}
                                · {x.entry_id.slice(0, 8)}
                              </option>
                            ))}
                          </select>
                        </label>
                      </Submit>
                    )}
                    {g.remaining === "0" && (
                      <Submit
                        action="archive"
                        label={t.archive}
                        id={g.id}
                        confirmText={t.archive + "?"}
                      />
                    )}
                  </>
                )}
              </article>
            );
          })}
          <h2>{t.history}</h2>
          {history.data.map((r, i) => (
            <div className="entry" key={i}>
              {r.created_at.slice(0, 10)} · {r.name} {r.reversed && t.reversed}
              <Amount
                minor={r.amount}
                currency={r.currency}
                digits={currencies[r.currency]}
              />
            </div>
          ))}
          <div className="tabs">
            {history.prev_page_url && (
              <a href={history.prev_page_url}>{t.prev}</a>
            )}
            {history.next_page_url && (
              <a href={history.next_page_url}>{t.next}</a>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
export default function Savings(props: Props) {
  return (
    <AppLayout capabilities={enabled} lang={props.lang}>
      <Content {...props} />
    </AppLayout>
  );
}
