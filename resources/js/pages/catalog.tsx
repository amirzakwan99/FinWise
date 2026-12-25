import { useState, type FormEvent } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Amount, Field, Notice, words, type Lang } from "../layouts/ui";
import { write } from "../features/request";
const copy = {
  en: {
    categories: "Categories",
    tags: "Tags",
    name: "Name",
    currency: "Currency",
    kind: "Type",
    asset: "Asset",
    cash: "Cash",
    wallet: "E-wallet",
    liability: "Liability",
    position: "Order",
    parent_id: "Parent category",
    create: "Create",
    save: "Save",
    edit: "Edit",
    archive: "Archive",
    archived: "Archived",
    q: "Search",
    prev: "Previous",
    next: "Next",
    invalid: "Check your details and try again.",
    confirm: "Archive this item? It will remain readable.",
    zero: "New accounts start at zero. Post opening balances in Activity.",
  },
  ms: {
    categories: "Kategori",
    tags: "Tag",
    name: "Nama",
    currency: "Mata wang",
    kind: "Jenis",
    asset: "Aset",
    cash: "Tunai",
    wallet: "E-dompet",
    liability: "Liabiliti",
    position: "Urutan",
    parent_id: "Kategori induk",
    create: "Cipta",
    save: "Simpan",
    edit: "Sunting",
    archive: "Arkibkan",
    archived: "Diarkibkan",
    q: "Cari",
    prev: "Sebelum",
    next: "Seterusnya",
    invalid: "Semak butiran dan cuba lagi.",
    confirm: "Arkibkan item ini? Anda masih boleh membacanya.",
    zero: "Akaun baharu bermula dengan sifar. Catat baki awal dalam Aktiviti.",
  },
};
type Row = {
  id: string;
  name: string;
  balance?: string;
  currency?: string;
  kind?: "cash" | "asset" | "wallet" | "liability";
  position?: number;
  parent_id?: string;
  archived_at?: string;
};
type Props = {
  lang: Lang;
  collection: "accounts" | "categories" | "tags";
  rows: {
    data: Row[];
    next_page_url: string | null;
    prev_page_url: string | null;
  };
  q: string;
  parents: Row[];
  currencies: Record<string, number>;
};
export default function Catalog({
  lang,
  collection,
  rows,
  q,
  parents,
  currencies,
}: Props) {
  const t = { ...words[lang], ...copy[lang] };
  const [edit, setEdit] = useState<Row>();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    const method = edit ? "PUT" : "POST";

    await send(edit, method, data);
  }
  async function send(
    row: Row | undefined,
    method: string,
    data = new FormData(),
  ) {
    if (busy) return;
    setBusy(true);

    const result = await write(
      "/" + collection + (row ? "/" + row.id : ""),
      method,
      data,
    );
    if (result) {
      setBusy(false);
      setError(result);
      location.hash = "editor";
    } else location.assign("/" + collection);
  }
  return (
    <AppLayout capabilities={enabled} lang={lang}>
      <div className="book">
        <p className="eyebrow">FinWise</p>
        <h1>{t[collection]}</h1>
        <div className="tabs">
          {(["accounts", "categories", "tags"] as const).map((c) => (
            <a
              key={c}
              aria-current={collection === c ? "page" : undefined}
              href={"/" + c}
            >
              {t[c]}
            </a>
          ))}
        </div>
        <div className="columns">
          <form
            id="editor"
            className="sheet"
            key={edit?.id ?? "new"}
            onSubmit={submit}
          >
            <h2>{edit ? t.edit : t.create}</h2>
            {error && (
              <p role="alert">
                {t.invalid}{" "}
                {Object.hasOwn(t, error) ? t[error as keyof typeof t] : ""}
              </p>
            )}
            <Field
              label={t.name}
              name="name"
              required
              maxLength={80}
              defaultValue={edit?.name}
            />
            {collection === "accounts" && (
              <>
                <label>
                  {t.kind}
                  <select name="kind" defaultValue={edit?.kind}>
                    {(["asset", "cash", "wallet", "liability"] as const).map(
                      (k) => (
                        <option key={k} value={k}>
                          {t[k]}
                        </option>
                      ),
                    )}
                  </select>
                </label>
                <label>
                  {t.currency}
                  <select
                    name="currency"
                    defaultValue={edit?.currency ?? "MYR"}
                  >
                    {Object.keys(currencies).map((c) => (
                      <option key={c}>{c}</option>
                    ))}
                  </select>
                </label>
                <Field
                  label={t.position}
                  name="position"
                  type="number"
                  min={0}
                  max={99999}
                  defaultValue={edit?.position ?? 0}
                  required
                />
                <small>{t.zero}</small>
              </>
            )}
            {collection === "categories" && (
              <label>
                {t.parent_id}
                <select name="parent_id" defaultValue={edit?.parent_id ?? ""}>
                  <option value="">—</option>
                  {parents
                    .filter(
                      (p) =>
                        p.id !== edit?.id &&
                        (!p.archived_at || p.id === edit?.parent_id),
                    )
                    .map((p) => (
                      <option key={p.id} value={p.id}>
                        {p.name}
                      </option>
                    ))}
                </select>
              </label>
            )}
            <button className="action" disabled={busy}>
              {edit ? t.save : t.create}
            </button>{" "}
            {edit && (
              <button
                type="button"
                className="text-link"
                onClick={() => {
                  setError("");
                  setEdit(undefined);
                }}
              >
                {t.close}
              </button>
            )}
          </form>
          <div>
            <form className="search">
              <Field label={t.q} name="q" defaultValue={q} />
              <button className="action">{t.q}</button>
            </form>
            {!rows.data.length && <Notice state="empty" />}
            {rows.data.map((row) => (
              <article key={row.id} className="sheet">
                <h2>{row.name}</h2>
                {row.kind && row.currency && (
                  <div>
                    {t[row.kind]} ·{" "}
                    <Amount
                      minor={row.balance ?? "0"}
                      currency={row.currency}
                      digits={currencies[row.currency]}
                    />
                  </div>
                )}
                {row.parent_id && (
                  <div>
                    {t.parent_id} ·{" "}
                    {parents.find((p) => p.id === row.parent_id)?.name}
                  </div>
                )}
                {row.archived_at ? (
                  <strong>{t.archived}</strong>
                ) : (
                  <div className="tabs">
                    <a
                      href="#editor"
                      onClick={() => {
                        setError("");
                        setEdit(row);
                      }}
                    >
                      {t.edit}
                    </a>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() => {
                        if (confirm(t.confirm)) void send(row, "DELETE");
                      }}
                    >
                      {t.archive}
                    </button>
                  </div>
                )}
              </article>
            ))}
            <div className="tabs">
              {rows.prev_page_url && <a href={rows.prev_page_url}>{t.prev}</a>}
              {rows.next_page_url && <a href={rows.next_page_url}>{t.next}</a>}
            </div>
          </div>
        </div>
      </div>
    </AppLayout>
  );
}
