import { useState } from "react";
import ConfirmModal from "./ConfirmModal.jsx";
import "./InvoiceActions.css";

const normalize = (s) => String(s || "").toLowerCase().replace(/[^a-z]/g, "");

export default function InvoiceActions({ invoice, onNotify, onView, onReceipt }) {
  const [loading, setLoading] = useState(false);
  const [sent, setSent] = useState(false);
  const [toast, setToast] = useState(null);
  const [confirming, setConfirming] = useState(false);

  const status = normalize(invoice.status); // overdue, duesoon, upcoming, paid
  const clientName = invoice.clientName || "client";

  const showToast = (type, message) => {
    setToast({ type, message });
    setTimeout(() => setToast(null), 3500);
  };

  const send = async (kind) => {
    setLoading(true);
    try {
      if (onNotify) {
        await onNotify(invoice, kind);
      } else {
        await new Promise((r) => setTimeout(r, 800)); // demo only, until the API is connected
      }
      setSent(true);
      showToast(
        "success",
        kind === "overdue"
          ? `Overdue notice sent to ${clientName}`
          : `Reminder sent to ${clientName}`
      );
    } catch (e) {
      showToast("error", "Could not send. Please try again.");
    } finally {
      setLoading(false);
      setConfirming(false);
    }
  };

  let button = null;

  if (status === "overdue") {
    button = (
      <button className="ia-btn ia-danger" disabled={loading} onClick={() => setConfirming(true)}>
        {loading ? "Sending..." : sent ? "Sent ✓" : "Send Notice"}
      </button>
    );
  } else if (status === "duesoon") {
    button = (
      <button className="ia-btn ia-warn" disabled={loading} onClick={() => send("reminder")}>
        {loading ? "Sending..." : sent ? "Sent ✓" : "Remind"}
      </button>
    );
  } else if (status === "upcoming") {
    button = (
      <button
        className="ia-btn ia-ghost"
        onClick={() => (onView ? onView(invoice) : showToast("info", `Details for ${invoice.id}`))}
      >
        View
      </button>
    );
  } else if (status === "paid") {
    button = (
      <button
        className="ia-btn ia-ghost"
        onClick={() => (onReceipt ? onReceipt(invoice) : showToast("info", "Receipt is not connected yet"))}
      >
        Receipt
      </button>
    );
  }

  return (
    <>
      {button}
      {/* stopPropagation keeps clicks in the dialog from also reaching the table row */}
      <div onClick={(e) => e.stopPropagation()}>
        <ConfirmModal
          open={confirming}
          title="Send overdue notice"
          confirmLabel={loading ? "Sending..." : "Send notice"}
          danger
          loading={loading}
          onConfirm={() => send("overdue")}
          onClose={() => !loading && setConfirming(false)}
        >
          An overdue payment notice will be emailed to{" "}
          <strong className="text-ink">{clientName}</strong>.
        </ConfirmModal>
      </div>
      {toast && <div className={`ia-toast ia-toast-${toast.type}`}>{toast.message}</div>}
    </>
  );
}