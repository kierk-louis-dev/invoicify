import { useEffect, useState } from "react";

export default function CommitBadge({ className = "" }) {
  const [commit, setCommit] = useState(null);

  useEffect(() => {
    const base = import.meta.env.VITE_API_URL || "http://localhost:8000/api";
    fetch(`${base}/version`)
      .then((r) => r.json())
      .then((d) => setCommit(d.commit))
      .catch(() => setCommit(null));
  }, []);

  if (!commit) return null;
  return <p className={`text-xs text-gray-400 ${className}`}>Version {commit}</p>;
}