import React from "react";
import { Link } from "react-router-dom";
import Modal from "./Modal.jsx";
import Button from "./Button.jsx";
import StatusBadge from "./StatusBadge.jsx";
import LoadingState from "./LoadingState.jsx";
import ErrorState from "./ErrorState.jsx";
import useInvoiceDetail from "../hooks/useInvoiceDetail.js";
import { formatCurrency, formatDate } from "../utils/format.js";

export default function InvoiceDetailModal({ invoice, onClose }) {
  const { data, detail, loading, error, reload } = useInvoiceDetail(invoice);

  const totalDue = data ? Number(data.amount || 0) + Number(data.lateFee || 0) : 0;
  const remaining = data?.remaining ?? Math.max(0, totalDue - Number(data?.paidAmount || 0));

  const footer = (
    <>
      <Button variant="outline" onClick={onClose}>
        Close
      </Button>
      {data?.clientId && (
        <Link to={`/clients/${data.clientId}`} onClick={onClose}>
          <Button variant="outline">View Client</Button>
        </Link>
      )}
      {data?.clientId && remaining > 0 && (
        <Link to={`/clients/${data.clientId}?pay=1`} onClick={onClose}>
          <Button variant="primary">Record Payment</Button>
        </Link>
      )}
    </>
  );

  return (
    <Modal
      open={Boolean(invoice)}
      onClose={onClose}
      title={data ? `Invoice ${data.id}` : "Invoice Details"}
      footer={footer}
      width="max-w-lg"
    >
      {loading && !detail ? (
        <LoadingState label="Loading invoice details…" />
      ) : error ? (
        <ErrorState error={error} onRetry={reload} />
      ) : data ? (
        <div className="space-y-5 text-sm">
          <div className="flex items-start justify-between gap-4 rounded-lg bg-gray-50 p-4">
            <div>
              <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Billing Period</p>
              <p className="mt-0.5 text-base font-semibold text-ink">{data.period}</p>
              <p className="mt-0.5 text-xs text-gray-500">
                Installment {data.installment}
                {data.termMonths ? ` of ${data.termMonths}` : ""}
              </p>
            </div>
            <StatusBadge status={data.status} />
          </div>

          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div className="rounded-lg border border-gray-100 p-3">
              <p className="text-xs font-medium text-gray-500">Client</p>
              <p className="mt-1 font-medium text-ink">{data.clientName || "-"}</p>
              {data.clientEmail && <p className="mt-0.5 text-xs text-gray-500">{data.clientEmail}</p>}
              {data.clientPhone && <p className="text-xs text-gray-500">{data.clientPhone}</p>}
            </div>
            <div className="rounded-lg border border-gray-100 p-3">
              <p className="text-xs font-medium text-gray-500">Property</p>
              <p className="mt-1 font-medium text-ink">{data.propertyName || "-"}</p>
              {data.propertyType && <p className="mt-0.5 text-xs text-gray-500">{data.propertyType}</p>}
            </div>
          </div>

          <div className="divide-y divide-gray-100 rounded-lg border border-gray-100">
            <div className="flex items-center justify-between px-4 py-2.5">
              <span className="text-gray-500">Due Date</span>
              <span className="num font-medium text-ink">{formatDate(data.dueDate)}</span>
            </div>
            <div className="flex items-center justify-between px-4 py-2.5">
              <span className="text-gray-500">Installment Amount</span>
              <span className="num font-medium text-ink">{formatCurrency(data.amount)}</span>
            </div>
            {data.lateFee > 0 && (
              <div className="flex items-center justify-between px-4 py-2.5">
                <span className="text-red-600">Late Fee</span>
                <span className="num font-medium text-red-600">{formatCurrency(data.lateFee)}</span>
              </div>
            )}
            <div className="flex items-center justify-between px-4 py-2.5">
              <span className="text-gray-500">Paid So Far</span>
              <span className="num font-medium text-ink">{formatCurrency(data.paidAmount)}</span>
            </div>
            <div className="flex items-center justify-between bg-gray-50 px-4 py-3">
              <span className="font-semibold text-ink">Remaining Balance</span>
              <span className="num text-base font-semibold text-ink">{formatCurrency(remaining)}</span>
            </div>
          </div>

          {data.payments?.length > 0 && (
            <div>
              <p className="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                Payments Applied
              </p>
              <div className="divide-y divide-gray-100 rounded-lg border border-gray-100">
                {data.payments.map((p) => (
                  <div key={p.id} className="flex items-center justify-between px-4 py-2.5">
                    <div>
                      <p className="num font-medium text-ink">{p.receiptNumber}</p>
                      <p className="text-xs text-gray-500">
                        {formatDate(p.date)} · {p.mode}
                      </p>
                    </div>
                    <span className="num font-medium text-ink">{formatCurrency(p.appliedAmount)}</span>
                  </div>
                ))}
              </div>
            </div>
          )}

          {(data.reminderSentAt || data.overdueNoticeSentAt) && (
            <div className="rounded-lg bg-gray-50 px-4 py-3 text-xs text-gray-500 space-y-1">
              {data.reminderSentAt && (
                <p>Due reminder last sent: {formatDate(data.reminderSentAt)}</p>
              )}
              {data.overdueNoticeSentAt && (
                <p>Overdue notice last sent: {formatDate(data.overdueNoticeSentAt)}</p>
              )}
            </div>
          )}
        </div>
      ) : null}
    </Modal>
  );
}
