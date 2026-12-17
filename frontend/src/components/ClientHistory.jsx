import React from "react";
import LoadingState from "./LoadingState.jsx";
import ErrorState from "./ErrorState.jsx";
import useFetch from "../hooks/useFetch.js";
import { clientsApi } from "../api/services.js";

const DOT = {
  payment: "bg-emerald-500",
  notification: "bg-sky-500",
  property: "bg-accent",
  client: "bg-gray-400",
};

const fmt = (iso) =>
  new Date(iso).toLocaleDateString("en-PH", { year: "numeric", month: "short", day: "numeric" });

/** Newest-first timeline for one client. `refreshKey` reloads it after a payment / new property. */
export default function ClientHistory({ clientId, refreshKey }) {
  const { data: events, loading, error, reload } = useFetch(
    () => clientsApi.history(clientId),
    [clientId, refreshKey]
  );

  if (loading) return <LoadingState label="Loading history…" />;
  if (error) return <ErrorState error={error} onRetry={reload} />;
  if (!events?.length) return <p className="py-6 text-center text-sm text-gray-500">No history yet.</p>;

  return (
    <ol className="max-h-[26rem] space-y-4 overflow-y-auto pr-2">
      {events.map((e, i) => (
        <li key={i} className="flex gap-3">
          <span className={`mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${DOT[e.type] || "bg-gray-400"}`} />
          <div className="min-w-0 flex-1">
            <p className="text-sm font-medium text-ink">{e.title}</p>
            {e.detail && <p className="truncate text-xs text-gray-500">{e.detail}</p>}
          </div>
          <span className="num shrink-0 text-xs text-gray-400">{fmt(e.date)}</span>
        </li>
      ))}
    </ol>
  );
}
