import { useState, type FormEvent } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Dates, Field, Notice, words, type Lang } from "../layouts/ui";
import { idempotencyKey, write } from "../features/request";
export const activity = {
  en: {
    income: "Income",
    expense: "Expense",
    opening: "Opening balance",
    refund: "Refund",
    transfer: "Transfer",
    reversal: "Reversal",
    reverse: "Reverse",
    replace: "Replace",
    confirm: "Reverse this posting on its original date?",
    account: "Account",
    target: "Destination",
    amount: "Amount",
    date: "Effective date",
    category: "Category",
    split: "Split expense",
    note: "Note",
    receipt: "Receipt",
    tags: "Tags",
    post: "Post",
    filter: "Filter",
    prev: "Previous",
    next: "Next",
    all: "All",
    kind: "Type",
    issue: "Check the amount, currency, date and selections.",
    conflict: "This entry conflicts with an earlier posting.",
    help: "Use Expense for card purchases and Transfer to pay a card.",
    equity: "Opening equity",
    detail: "Entry details",
    source: "Original",
    file: "Receipt · PNG or JPEG up to 768 KB",
  },
  ms: {
    income: "Pendapatan",
    expense: "Perbelanjaan",
    opening: "Baki awal",
    refund: "Bayaran balik",
    transfer: "Pindahan",
    reversal: "Pembalikan",
    reverse: "Balikkan",
    replace: "Ganti",
    confirm: "Balikkan catatan ini pada tarikh asal?",
    account: "Akaun",
    target: "Destinasi",
    amount: "Amaun",
    date: "Tarikh berkuat kuasa",
    category: "Kategori",
    split: "Pecah perbelanjaan",
    note: "Nota",
    receipt: "Resit",
    tags: "Tag",
    post: "Catat",
    filter: "Tapis",
    prev: "Sebelum",
    next: "Seterusnya",
    all: "Semua",
    kind: "Jenis",
    issue: "Semak amaun, mata wang, tarikh dan pilihan.",
    conflict: "Bercanggah dengan catatan terdahulu.",
    help: "Pilih Perbelanjaan untuk belian kad dan Pindahan untuk membayar kad.",
    equity: "Ekuiti awal",
    detail: "Butiran catatan",
    source: "Asal",
    file: "Resit · PNG atau JPEG sehingga 768 KB",
  },
};
const kinds = ["expense", "income", "transfer", "refund", "opening"] as const;
type Kind = (typeof kinds)[number];
export type Entry = {
  id: string;
  kind: Kind | "reversal";
  amount: string;
  currency: string;
  effective_date: string;
  note?: string;
  reversed_by?: string;
  reversal_of?: string;
  replacement_of?: string;
};
type Choice = { name: string; id: string; archived_at?: string };
type Props = {
  lang: Lang;
  today: string;
  filters: { from?: string; to?: string; account?: string };
  items: { data: Entry[]; next_page_url?: string; prev_page_url?: string };
  accounts: (Choice & { currency: string })[];
  categories: Choice[];
  tags: Choice[];
  currencies: Record<string, number>;
  detail?: {
    item: Entry;
    lines: { account_id?: string; category_id?: string; minor: string }[];
    tags: string[];
    receipt?: string;
  };
};
export function Row({
  item,
  lang,
  digits,
}: {
  item: Entry;
  lang: Lang;
  digits: number;
}) {
  const t = activity[lang];
  return (
    <a className="entry" href={"/transactions/" + item.id}>
      <span>
        <strong>{t[item.kind]}</strong> {item.reversed_by && " · " + t.reversal}
        <br />
        {item.effective_date} {item.note}
      </span>
      <Amount minor={item.amount} currency={item.currency} digits={digits} />
    </a>
  );
}
export default function Journal({
  lang,
  today,
  filters,
  items,
  accounts,
  categories,
  tags,
  currencies,
  detail,
}: Props) {
  const t = { ...activity[lang], ...words[lang] };
  const active = accounts.filter((a) => !a.archived_at);
  const [account, setAccount] = useState(active[0]?.id);
  const currency = active.find((a) => a.id === account)?.currency;
  const [kind, setKind] = useState<Kind>("expense");
  const [parts, setParts] = useState(1);
  const [key] = useState(idempotencyKey);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const item = detail?.item;
  const replacing =
    item?.reversed_by && new URLSearchParams(location.search).has("replace");
  const options = (rows: Choice[]) =>
    rows.map((a) => (
      <option key={a.id} value={a.id}>
        {a.name}
      </option>
    ));
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (busy) return;
    const body = new FormData(e.currentTarget);
    const reverse = body.get("kind") === "reversal";
    if (reverse && !confirm(t.confirm)) return;
    if (!reverse && parts === 1 && body.has("splits[0][category_id]"))
      body.set("splits[0][amount]", String(body.get("amount")));
    setBusy(true);
    const result = await write(
      "/transactions",
      "POST",
      body,
      reverse ? item!.id : key,
    );
    if (result) {
      setBusy(false);
      setError(result);
      window.scrollTo(0, 0);
    } else location.assign("/transactions" + (reverse ? "/" + item!.id : ""));
  }
  return (
    <AppLayout capabilities={enabled} lang={lang}>
      <div className="book">
        <h1>{t.activity}</h1>
        {error && (
          <p role="alert">
            {error === "conflict"
              ? t.conflict
              : error === "offline"
                ? t.offline
                : t.issue}
          </p>
        )}
        {detail && (
          <article className="sheet">
            <h2>{t.detail}</h2>
            <Row
              item={detail.item}
              lang={lang}
              digits={currencies[detail.item.currency]}
            />
            {detail.lines.map((line, i) => (
              <div key={i} className="entry">
                {[...accounts, ...categories].find(
                  (x) => x.id === (line.account_id ?? line.category_id),
                )?.name ?? t.equity}
                <Amount
                  minor={line.minor}
                  currency={detail.item.currency}
                  digits={currencies[detail.item.currency]}
                />
              </div>
            ))}
            {tags
              .filter((x) => detail.tags.includes(x.id))
              .map((x) => (
                <span key={x.id}>#{x.name} </span>
              ))}
            <div className="tabs">
              {detail.receipt && (
                <a href={"/receipts/" + detail.receipt}>{t.receipt}</a>
              )}
              {(item?.reversal_of || item?.replacement_of) && (
                <a
                  href={
                    "/transactions/" + (item.reversal_of ?? item.replacement_of)
                  }
                >
                  {t.source}
                </a>
              )}
              {item?.reversed_by ? (
                <>
                  <a href={"/transactions/" + item.reversed_by}>{t.reversal}</a>
                  <a href={"?replace=1#add"}>{t.replace}</a>
                </>
              ) : (
                !item?.reversal_of && (
                  <form onSubmit={submit}>
                    <input type="hidden" name="kind" value="reversal" />
                    <input type="hidden" name="reversal_of" value={item?.id} />
                    <button disabled={busy}>{t.reverse}</button>
                  </form>
                )
              )}
            </div>
          </article>
        )}
        <div className="columns">
          {currency ? (
            <form className="sheet" id="add" onSubmit={submit}>
              <h2>{replacing ? t.replace : t.add}</h2>
              <small>{t.help}</small>
              {replacing && (
                <input type="hidden" name="replacement_of" value={item?.id} />
              )}
              <label>
                {t.kind}
                <select
                  name="kind"
                  value={kind}
                  onChange={(e) => {
                    setKind(e.target.value as Kind);
                    setParts(1);
                  }}
                >
                  {kinds.map((k) => (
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
                  onChange={(e) => setAccount(e.target.value)}
                >
                  {options(active)}
                </select>
              </label>
              <input type="hidden" name="currency" value={currency} />
              <Field
                label={t.amount + " · " + currency}
                name="amount"
                required
                inputMode="decimal"
                maxLength={24}
              />
              <Field
                label={t.date}
                name="effective_date"
                type="date"
                required
                defaultValue={today}
              />
              {kind === "transfer" ? (
                <label>
                  {t.target}
                  <select name="to_id" required>
                    {options(
                      active.filter(
                        (a) => a.currency === currency && a.id !== account,
                      ),
                    )}
                  </select>
                </label>
              ) : (
                kind !== "opening" && (
                  <>
                    {Array.from({ length: parts }, (_, i) => (
                      <div key={i}>
                        <label>
                          {t.category}
                          <select
                            name={"splits[" + i + "][category_id]"}
                            required
                          >
                            {options(categories.filter((c) => !c.archived_at))}
                          </select>
                        </label>
                        {parts > 1 && (
                          <Field
                            label={t.amount + " " + (i + 1) + " · " + currency}
                            name={"splits[" + i + "][amount]"}
                            inputMode="decimal"
                            required
                          />
                        )}
                      </div>
                    ))}
                    {kind === "expense" && (
                      <div className="tabs">
                        <button
                          type="button"
                          disabled={parts >= 20}
                          onClick={() => setParts(parts + 1)}
                        >
                          + {t.split}
                        </button>
                        {parts > 1 && (
                          <button
                            type="button"
                            onClick={() => setParts(parts - 1)}
                          >
                            − {t.split}
                          </button>
                        )}
                      </div>
                    )}
                  </>
                )
              )}
              {!!tags.length && (
                <label>
                  {t.tags}
                  <select multiple name="tags[]">
                    {options(tags.filter((a) => !a.archived_at))}
                  </select>
                </label>
              )}
              <Field label={t.note} name="note" maxLength={180} />
              <Field
                label={t.file}
                type="file"
                name="file"
                accept="image/png,image/jpeg"
              />
              <button className="action" disabled={busy}>
                {t.post}
              </button>
            </form>
          ) : (
            <a className="action" href="/accounts">
              {t.accounts}
            </a>
          )}
          <div>
            <form action="/transactions" className="sheet">
              <Dates {...filters} />
              <label>
                {t.account}
                <select name="account" defaultValue={filters.account}>
                  <option value="">{t.all}</option>
                  {options(accounts)}
                </select>
              </label>
              <button className="action">{t.filter}</button>
            </form>
            {items.data.length ? (
              items.data.map((row) => (
                <Row
                  key={row.id}
                  item={row}
                  lang={lang}
                  digits={currencies[row.currency]}
                />
              ))
            ) : (
              <Notice state="empty" />
            )}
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
