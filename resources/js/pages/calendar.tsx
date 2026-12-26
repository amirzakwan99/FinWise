import AppLayout, { enabled } from "../layouts/app-layout";
import { Field, type Lang } from "../layouts/ui";
import { Submit } from "../features/module";
import { useState } from "react";
type Source = "manual" | "recurring" | "debts" | "commitments";
type Item = {
  name: string;
  source: Source;
  id: string;
  day: string;
  clock?: string;
  utc?: string;
  original?: string;
  zone?: string;
  local?: string;
};
function download(rows: Item[]) {
  const stamp =
    new Date().toISOString().replace(/[-:]/g, "").slice(0, 15) + "Z";
  const lines = [
    "BEGIN:VCALENDAR",
    "VERSION:2.0",
    "PRODID:-//FinWise//Calendar//EN",
  ];
  for (const e of rows) {
    lines.push(
      "BEGIN:VEVENT",
      "UID:" + e.source + "-" + e.id + "@finwise",
      "DTSTAMP:" + stamp,
      e.utc
        ? "DTSTART:" + e.utc
        : "DTSTART;VALUE=DATE:" + e.day.replaceAll("-", ""),
      "SUMMARY:" +
        e.name.replace(/([\\;,])/g, "\\$1").replace(/\r\n?|\n/g, "\\n"),
      "END:VEVENT",
    );
  }
  lines.push("END:VCALENDAR");
  const encoder = new TextEncoder();
  const data = lines
    .map((line) => {
      let result = "",
        bytes = 0;
      for (const ch of line) {
        const size = encoder.encode(ch).length;
        if (bytes + size > 75) {
          result += "\r\n ";
          bytes = 1;
        }
        result += ch;
        bytes += size;
      }
      return result + "\r\n";
    })
    .join("");
  const a = document.createElement("a");
  a.href = URL.createObjectURL(
    new Blob([data], { type: "text/calendar;charset=utf-8" }),
  );
  a.download = "finwise.ics";
  a.click();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
export default function Calendar({
  lang,
  zone,
  month,
  events,
  today,
  providers,
  limited,
}: {
  lang: Lang;
  zone: string;
  month: string;
  events: Item[];
  today: string;
  providers: Source[];
  limited: boolean;
}) {
  const t =
    lang === "en"
      ? {
          title: "Calendar",
          prev: "Previous",
          next: "Next",
          all: "All",
          manual: "Manual",
          debts: "Loan estimate",
          recurring: "Recurring",
          commitments: "Bill",
          source: "Source",
          agenda: "Agenda",
          month: "Month",
          name: "Event name",
          time: "Time (blank for all day)",
          zone: "Time zone",
          date: "Date",
          add: "Add event",
          edit: "Edit event",
          save: "Save changes",
          export: "Export ICS",
          warning:
            "This file includes private event names, dates and times. Download the visible events?",
          empty: "No events",
          limit: "Showing the first 500 events.",
        }
      : {
          title: "Kalendar",
          prev: "Sebelumnya",
          next: "Seterusnya",
          all: "Semua",
          manual: "Manual",
          debts: "Anggaran pinjaman",
          recurring: "Berulang",
          commitments: "Bil",
          source: "Sumber",
          agenda: "Agenda",
          month: "Bulan",
          name: "Nama acara",
          time: "Masa (kosong untuk sepanjang hari)",
          zone: "Zon masa",
          date: "Tarikh",
          add: "Tambah acara",
          edit: "Edit acara",
          save: "Simpan perubahan",
          export: "Eksport ICS",
          warning:
            "Fail ini mengandungi nama, tarikh dan masa acara peribadi. Muat turun acara yang dipaparkan?",
          empty: "Tiada acara",
          limit: "Memaparkan 500 acara pertama.",
        };
  const [source, setSource] = useState("");
  const [day, setDay] = useState("");
  const [grid, setGrid] = useState(false);
  const first = new Date(month + "-01T00:00Z");
  const shift = (m: number, d = 1) =>
    new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + m, d));
  const filtered = events.filter((e) => !source || e.source === source);
  const rows = filtered.filter((e) => !day || e.day === day);
  const form = (item?: Item) => (
    <Submit
      action={item ? "edit" : "create"}
      id={item?.id}
      label={item ? t.save : t.add}
    >
      <Field
        name="name"
        label={t.name}
        defaultValue={item?.name}
        maxLength={100}
        required
      />
      <Field
        name="day"
        label={t.date}
        type="date"
        required
        defaultValue={
          item?.original ??
          (day || (today.startsWith(month) ? today : month + "-01"))
        }
      />
      <Field
        name="local"
        label={t.time}
        type="time"
        defaultValue={item?.local ?? ""}
      />
      <Field
        name="zone"
        label={t.zone}
        required
        defaultValue={item?.zone ?? zone}
      />
    </Submit>
  );
  return (
    <AppLayout lang={lang} capabilities={enabled}>
      <div className="book">
        <h1>{t.title}</h1>
        <section className="sheet">
          <nav className="tabs">
            <a href={"?month=" + shift(-1).toISOString().slice(0, 7)}>
              {t.prev}
            </a>
            <strong>{month}</strong>
            <a href={"?month=" + shift(1).toISOString().slice(0, 7)}>
              {t.next}
            </a>
          </nav>
          <label>
            {t.source}
            <select value={source} onChange={(e) => setSource(e.target.value)}>
              <option value="">{t.all}</option>
              {providers.map((k) => (
                <option key={k} value={k}>
                  {t[k]}
                </option>
              ))}
            </select>
          </label>
          <button
            className="text-link"
            onClick={() => {
              setGrid(!grid);
              setDay("");
            }}
          >
            {grid ? t.agenda : t.month}
          </button>
          {grid && (
            <div className="calendar-grid">
              {Array.from({ length: first.getUTCDay() }, (_, n) => (
                <i key={n} />
              ))}
              {Array.from({ length: shift(1, 0).getUTCDate() }, (_, i) => {
                const date = shift(0, i + 1)
                  .toISOString()
                  .slice(0, 10);
                const n = filtered.filter((x) => x.day === date).length;
                return (
                  <button
                    className="text-link"
                    key={date}
                    aria-pressed={date === day}
                    onClick={() => setDay(date === day ? "" : date)}
                  >
                    <span>
                      {new Intl.DateTimeFormat(lang, {
                        weekday: "short",
                        timeZone: "UTC",
                      }).format(shift(0, i + 1))}
                    </span>{" "}
                    {i + 1} {n > 0 && <strong>({n})</strong>}
                  </button>
                );
              })}
            </div>
          )}
          {limited && <p role="status">{t.limit}</p>}
        </section>
        <div className="columns">
          <section className="sheet">
            <h2>
              {t.agenda} · {zone}
            </h2>
            {!rows.length ? (
              t.empty
            ) : (
              <button
                className="text-link"
                onClick={() => {
                  if (confirm(t.warning)) download(rows);
                }}
              >
                {t.export}
              </button>
            )}
            {rows.map((e) => (
              <article key={e.source + e.id}>
                <h3>{e.name}</h3>
                {e.day} {e.clock} · {t[e.source]}
                {e.source === "manual" && (
                  <details>
                    <summary>{t.edit}</summary>
                    {form(e)}
                  </details>
                )}
              </article>
            ))}
          </section>
          <section className="sheet" key={day}>
            <h2>{t.add}</h2>
            {form()}
          </section>
        </div>
      </div>
    </AppLayout>
  );
}
