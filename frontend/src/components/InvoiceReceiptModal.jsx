import React from "react";
import Modal from "./Modal.jsx";
import Button from "./Button.jsx";
import StatusBadge from "./StatusBadge.jsx";
import LoadingState from "./LoadingState.jsx";
import ErrorState from "./ErrorState.jsx";
import useInvoiceDetail from "../hooks/useInvoiceDetail.js";
import { formatCurrency, formatDate } from "../utils/format.js";

export default function InvoiceReceiptModal({ invoice, onClose }) {
  const { data, detail, loading, error, reload } = useInvoiceDetail(invoice);

  const payments = data?.payments || [];
  const latestPayment = payments[0] || null;

  const handlePrint = () => {
    window.print();
  };

  const footer = (
    <div className="flex w-full justify-end gap-2 print:hidden">
      <Button variant="outline" onClick={onClose}>
        Close
      </Button>
      <Button variant="primary" onClick={handlePrint} disabled={loading && !detail}>
        Print Receipt
      </Button>
    </div>
  );

  return (
    <Modal
      open={Boolean(invoice)}
      onClose={onClose}
      title={latestPayment ? `Receipt ${latestPayment.receiptNumber}` : `Receipt ${data?.id || ""}`}
      footer={footer}
      width="max-w-lg"
    >
      {loading && !detail ? (
        <LoadingState label="Loading receipt…" />
      ) : error ? (
        <ErrorState error={error} onRetry={reload} />
      ) : data ? (
        <div className="receipt-printable space-y-5 text-sm">
          <div className="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wider text-accent">
                Love Realty · Invoicify
              </p>
              <h4 className="mt-1 text-base font-semibold text-ink">Official Payment Receipt</h4>
              {latestPayment && (
                <p className="num mt-0.5 text-xs text-gray-500">
                  Receipt No. {latestPayment.receiptNumber}
                </p>
              )}
            </div>
            <StatusBadge status={data.status} />
          </div>

          <div className="grid grid-cols-2 gap-3 rounded-lg bg-gray-50 p-4">
            <div>
              <p className="text-xs text-gray-500">Received From</p>
              <p className="mt-0.5 font-semibold text-ink">{data.clientName || "—"}</p>
              {data.propertyName && (
                <p className="mt-0.5 text-xs text-gray-500">{data.propertyName}</p>
              )}
            </div>
            <div className="text-right">
              <p className="text-xs text-gray-500">Paid Date</p>
              <p className="num mt-0.5 font-semibold text-ink">
                {formatDate(latestPayment?.date || data.paidAt || data.dueDate)}
              </p>
              {latestPayment?.recordedBy && (
                <p className="mt-0.5 text-xs text-gray-500">By {latestPayment.recordedBy}</p>
              )}
            </div>
          </div>

          <div className="divide-y divide-gray-100 rounded-lg border border-gray-100">
            <div className="flex items-center justify-between px-4 py-2.5">
              <span className="text-gray-500">Invoice #</span>
              <span className="num font-medium text-ink">{data.id}</span>
            </div>
            <div className="flex items-center justify-between px-4 py-2.5">
              <span className="text-gray-500">Billing Period</span>
              <span className="font-medium text-ink">
                {data.period} (Installment {data.installment}
                {data.termMonths ? ` of ${data.termMonths}` : ""})
              </span>
            </div>
            <div className="flex items-center justify-between px-4 py-2.5">
              <span className="text-gray-500">Invoice Amount</span>
              <span className="num font-medium text-ink">{formatCurrency(data.amount)}</span>
            </div>
            {data.lateFee > 0 && (
              <div className="flex items-center justify-between px-4 py-2.5">
                <span className="text-gray-500">Late Fee</span>
                <span className="num font-medium text-ink">{formatCurrency(data.lateFee)}</span>
              </div>
            )}
            <div className="flex items-center justify-between bg-gray-50 px-4 py-3">
              <span className="font-semibold text-ink">Total Paid</span>
              <span className="num text-base font-semibold text-ink">
                {formatCurrency(data.paidAmount)}
              </span>
            </div>
          </div>

          {payments.length > 0 ? (
            <div>
              <p className="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                Payment Details
              </p>
              <div className="divide-y divide-gray-100 rounded-lg border border-gray-100">
                {payments.map((p) => (
                  <div key={p.id} className="flex items-center justify-between gap-4 px-4 py-2.5">
                    <div>
                      <p className="num font-medium text-ink">{p.receiptNumber}</p>
                      <p className="text-xs text-gray-500">
                        {formatDate(p.date)} · {p.mode}
                        {p.reference ? ` (${p.reference})` : ""} · {p.type}
                      </p>
                    </div>
                    <span className="num font-medium text-ink">{formatCurrency(p.appliedAmount)}</span>
                  </div>
                ))}
              </div>
            </div>
          ) : (
            <p className="rounded-lg bg-gray-50 px-4 py-3 text-xs text-gray-500">
              This invoice is marked as paid. No itemized payment transaction is linked.
            </p>
          )}
        </div>
      ) : null}
    </Modal>
  );
}
