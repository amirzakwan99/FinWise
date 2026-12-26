import { useContext, useState } from "react";
import AppLayout, { enabled } from "../layouts/app-layout";
import { Table, Field, Preferences, type Lang } from "../layouts/ui";
import { Options, Submit, type Choice } from "../features/module";
type Report = {
  id: string;
  kind: "accounts" | "transactions" | "networth";
  account_id: string | null;
  start_date: string;
  end_date: string;
  expires_at: string;
  format: string;
  status: "ready" | "queued" | "failed";
  summary:
    | {
        currency: string;
        entries: number;
        debits: string;
        credits: string;
        net: string;
      }[]
    | null;
};
type Props = {
  lang: Lang;
  accounts: Choice[];
  today: string;
  snapshots: boolean;
  exports: Report[];
};
function ReportsView({
  lang,
  accounts,
  today,
  snapshots,
  exports: reports,
}: Props) {
  const { hidden } = useContext(Preferences);
  const [kind, set] = useState("transactions");
  const t =
    lang === "en"
      ? {
          title: "Reports",
          kind: "Report",
          transactions: "Transaction movements",
          accounts: "Account movements",
          networth: "Net worth snapshots",
          start: "From",
          end: "Through",
          account: "Account",
          all: "All accounts",
          format: "Format",
          confirm: "I want to export these private records.",
          warning:
            "Downloaded copies contain unmasked financial data. Continue?",
          create: "Request export",
          retry: "Retry",
          queued: "Queued",
          failed: "Failed",
          ready: "Ready",
          download: "Download",
          expires: "Expires",
          refresh: "Refresh status",
          currency: "Currency",
          entries: "Postings",
          debits: "Debits",
          credits: "Credits",
          net: "Net",
          info: "Each transfer has two sides. PDF summarizes account movements by currency. Private files expire in 24 hours.",
        }
      : {
          title: "Laporan",
          kind: "Laporan",
          transactions: "Pergerakan transaksi",
          accounts: "Pergerakan akaun",
          networth: "Rekod nilai bersih",
          start: "Dari",
          end: "Hingga",
          account: "Akaun",
          all: "Semua akaun",
          format: "Format",
          confirm: "Saya mahu mengeksport rekod peribadi ini.",
          warning:
            "Salinan mengandungi maklumat kewangan tanpa perlindungan paparan. Teruskan?",
          create: "Mohon eksport",
          retry: "Cuba lagi",
          queued: "Dalam giliran",
          failed: "Gagal",
          ready: "Sedia",
          download: "Muat turun",
          expires: "Luput",
          refresh: "Muat semula",
          currency: "Mata wang",
          entries: "Catatan",
          debits: "Debit",
          credits: "Kredit",
          net: "Bersih",
          info: "Setiap pindahan mempunyai dua sisi. PDF meringkaskan pergerakan akaun mengikut mata wang. Fail luput dalam 24 jam.",
        };
  const confirmation = (
    <label>
      <input type="checkbox" name="confirmed" required />
      {t.confirm}
    </label>
  );
  return (
    <div className="book">
      <h1>{t.title}</h1>
      <div className="columns">
        <section className="sheet">
          <p>{t.info}</p>
          <Submit action="export" label={t.create} confirmText={t.warning}>
            <label>
              {t.kind}
              <select
                name="kind"
                value={kind}
                onChange={(e) => set(e.target.value)}
              >
                <option value="transactions">{t.transactions}</option>
                <option value="accounts">{t.accounts}</option>
                {snapshots && <option value="networth">{t.networth}</option>}
              </select>
            </label>
            <Field
              name="start_date"
              type="date"
              label={t.start}
              defaultValue={today.slice(0, 8) + "01"}
              required
            />
            <Field
              name="end_date"
              type="date"
              label={t.end}
              defaultValue={today}
              required
            />
            {kind !== "networth" && (
              <label>
                {t.account}
                <select name="account_id">
                  <option value="">{t.all}</option>
                  <Options items={accounts} />
                </select>
              </label>
            )}
            <label>
              {t.format}
              <select name="format">
                <option value="csv">CSV</option>
                <option value="xlsx">XLSX</option>
                {kind !== "networth" && <option value="pdf">PDF</option>}
              </select>
            </label>
            {confirmation}
          </Submit>
        </section>
        <section className="sheet">
          <a className="text-link" href="/reports">
            {t.refresh}
          </a>
          {reports.map((r) => (
            <article key={r.id}>
              <h2>
                {t[r.kind]} · {r.format.toUpperCase()}
              </h2>
              <p>
                {r.start_date} – {r.end_date}{" "}
                {accounts.find((a) => a.id === r.account_id)?.name}
              </p>
              <strong>{t[r.status]}</strong> · {t.expires}{" "}
              {new Date(r.expires_at).toLocaleString(lang)}
              {r.status === "ready" && (
                <p>
                  <a
                    className="text-link"
                    href={"/reports/" + r.id}
                    onClick={(e) => {
                      if (!confirm(t.warning)) e.preventDefault();
                    }}
                  >
                    {t.download}
                  </a>
                </p>
              )}
              {r.status === "failed" && (
                <Submit
                  action="retry"
                  id={r.id}
                  label={t.retry}
                  confirmText={t.warning}
                >
                  {confirmation}
                </Submit>
              )}
              {r.format === "pdf" && r.summary && (
                <Table caption={t[r.kind]}>
                  <thead>
                    <tr>
                      {(
                        [
                          "currency",
                          "entries",
                          "debits",
                          "credits",
                          "net",
                        ] as const
                      ).map((k) => (
                        <th key={k} scope="col">
                          {t[k]}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody>
                    {r.summary.map((x) => (
                      <tr key={x.currency}>
                        <th scope="row">{x.currency}</th>
                        {(["entries", "debits", "credits", "net"] as const).map(
                          (k) => (
                            <td key={k}>{hidden ? "••••" : x[k]}</td>
                          ),
                        )}
                      </tr>
                    ))}
                  </tbody>
                </Table>
              )}
            </article>
          ))}
        </section>
      </div>
    </div>
  );
}
export default function Reports(props: Props) {
  return (
    <AppLayout lang={props.lang} capabilities={enabled}>
      <ReportsView {...props} />
    </AppLayout>
  );
}
