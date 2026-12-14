import React from "react";
import { Link } from "react-router-dom";
import Modal from "./Modal.jsx";
import Button from "./Button.jsx";
import StatusBadge from "./StatusBadge.jsx";

export default function NotificationDetailModal({ notification, onClose, onResend, resending = false }) {
  const footer = (
    <>
      <Button variant="outline" onClick={onClose}>
        Close
      </Button>
      {onResend && notification && (
        <Button
          variant="primary"
          loading={resending}
          onClick={() => onResend(notification)}
        >
          Resend Email
        </Button>
      )}
    </>
  );

  return (
    <Modal
      open={Boolean(notification)}
      onClose={onClose}
      title={notification?.type || "Notification Details"}
      footer={footer}
      width="max-w-lg"
    >
      {notification && (
        <div className="space-y-4 text-sm">
          <div className="flex items-start justify-between gap-3 rounded-lg bg-gray-50 p-4">
            <div className="min-w-0">
              <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Subject</p>
              <p className="mt-0.5 font-semibold text-ink">{notification.subject}</p>
            </div>
            <StatusBadge status={notification.status} />
          </div>

          <div className="divide-y divide-gray-100 rounded-lg border border-gray-100">
            {notification.client && (
              <div className="flex items-center justify-between gap-4 px-4 py-2.5">
                <span className="text-gray-500">Recipient</span>
                {notification.clientId ? (
                  <Link
                    to={`/clients/${notification.clientId}`}
                    onClick={onClose}
                    className="font-medium text-accent hover:underline"
                  >
                    {notification.client}
                  </Link>
                ) : (
                  <span className="font-medium text-ink">{notification.client}</span>
                )}
              </div>
            )}
            <div className="flex items-center justify-between gap-4 px-4 py-2.5">
              <span className="text-gray-500">Type</span>
              <span className="font-medium text-ink">{notification.type}</span>
            </div>
            <div className="flex items-center justify-between gap-4 px-4 py-2.5">
              <span className="text-gray-500">Sent</span>
              <span className="num font-medium text-ink">{notification.sentAt}</span>
            </div>
          </div>

          <div>
            <p className="mb-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">
              Message
            </p>
            <div className="whitespace-pre-line rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm leading-relaxed text-ink">
              {notification.body || "No message body recorded."}
            </div>
          </div>

          {notification.status === "Failed" && notification.error && (
            <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
              <span className="font-semibold">Delivery error:</span> {notification.error}
            </div>
          )}
        </div>
      )}
    </Modal>
  );
}
