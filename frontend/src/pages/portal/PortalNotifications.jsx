import React, { useState } from "react";
import PageHeader from "../../components/PageHeader.jsx";
import Card from "../../components/Card.jsx";
import Table from "../../components/Table.jsx";
import StatusBadge from "../../components/StatusBadge.jsx";
import ErrorState from "../../components/ErrorState.jsx";
import NotificationDetailModal from "../../components/NotificationDetailModal.jsx";
import useFetch from "../../hooks/useFetch.js";
import { portalApi } from "../../api/services.js";

export default function PortalNotifications() {
  const { data: items, loading, error, reload } = useFetch(() => portalApi.notifications(), []);
  const [selected, setSelected] = useState(null);

  const columns = [
    { key: "sentAt", header: "Sent", render: (r) => <span className="num">{r.sentAt}</span> },
    { key: "type", header: "Type", render: (r) => <span className="font-medium text-ink">{r.type}</span> },
    { key: "subject", header: "Subject", className: "max-w-md truncate" },
    { key: "status", header: "Status", render: (r) => <StatusBadge status={r.status} /> },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Notifications"
        subtitle="Reminders, overdue notices, and payment receipts sent to you."
      />
      <Card>
        {error ? (
          <ErrorState error={error} onRetry={reload} />
        ) : (
          <Table
            columns={columns}
            rows={items || []}
            loading={loading}
            onRowClick={setSelected}
            emptyTitle="No notifications yet"
            emptyBody="Reminders, overdue notices, and payment receipts will appear here once sent."
          />
        )}
      </Card>

      <NotificationDetailModal notification={selected} onClose={() => setSelected(null)} />
    </div>
  );
}
