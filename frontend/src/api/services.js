import http from "./http.js";

/**
 * One function per backend endpoint. Pages never call axios directly, so
 * if an endpoint changes there is exactly one place to edit.
 * Forms use camelCase; the API expects snake_case mapped here.
 */
const body = (promise) => promise.then((res) => res.data);
const data = (promise) => body(promise).then((res) => res.data);

export const authApi = {
  // The role is NOT sent: the server decides it from the account.
  login: ({ email, password }) => body(http.post("/login", { email, password })),
  // Which kind of account an email belongs to only used for the login screen's hint. Resolves to { role, label }.
  checkRole: (email) => body(http.get("/auth/check-role", { params: { email } })),
  // Emails a reset link. The answer is the same whether or not the account exists.
  forgotPassword: (email) => body(http.post("/forgot-password", { email })),
  resetPassword: ({ email, token, password, passwordConfirmation }) =>
    body(http.post("/reset-password", { email, token, password, password_confirmation: passwordConfirmation })),
  me: () => body(http.get("/me")),
  logout: () => http.post("/logout"),
};

// Self-service account edits for every role (profile drawer in the top-right menu).
// Each resolves to { message, user } with the refreshed session user.
export const profileApi = {
  updateName: (name) => body(http.post("/user/update-profile", { name })),
  updateEmail: ({ email, currentPassword }) =>
    body(http.post("/user/update-email", { email, current_password: currentPassword })),
  // Profile picture: a 256px JPEG data URL made in the browser (see utils/image.js).
  uploadAvatar: (avatar) => body(http.post("/user/avatar", { avatar })),
  removeAvatar: () => body(http.delete("/user/avatar")),
  changePassword: (f) =>
    body(
      http.post("/user/change-password", {
        current_password: f.currentPassword,
        password: f.password,
        password_confirmation: f.passwordConfirmation,
      })
    ),
};

export const dashboardApi = {
  get: () => data(http.get("/dashboard")),
};

// Optional map pin sent with a client's property. Empty values become null, which clears the pin on edit.
const locationPayload = (f) => {
  const hasPin = f.latitude !== "" && f.latitude != null && f.longitude !== "" && f.longitude != null;
  return {
    latitude: hasPin ? Number(f.latitude) : null,
    longitude: hasPin ? Number(f.longitude) : null,
    address: f.address?.trim() || null,
    location_notes: f.locationNotes?.trim() || null,
  };
};

export const clientsApi = {
  list: (params) => data(http.get("/clients", { params })),
  get: (id) => data(http.get(`/clients/${id}`)),
  // Resolves to { data: client, welcomeEmail: { sent, error }, temporaryPassword }
  // temporaryPassword is only present when the welcome email could not be sent.
  create: (f) =>
    body(
      http.post("/clients", {
        first_name: f.firstName,
        middle_name: f.middleName || null,
        last_name: f.lastName,
        email: f.email,
        phone: f.phone || null,
        property_name: f.propertyName,
        property_type: f.propertyType,
        total_price: f.totalPrice,
        monthly_amount: f.monthlyAmount,
        term_months: f.termMonths,
        first_due_date: f.firstDueDate,
        ...locationPayload(f),
      })
    ),
  update: (id, f) =>
    data(
      http.put(`/clients/${id}`, {
        first_name: f.firstName,
        middle_name: f.middleName || null,
        last_name: f.lastName,
        email: f.email,
        phone: f.phone || null,
        property_name: f.propertyName,
        property_type: f.propertyType,
        total_price: f.totalPrice,
        monthly_amount: f.monthlyAmount,
        term_months: f.termMonths,
        ...locationPayload(f),
      })
    ),
  // list({ archived: 1 }) returns archived clients instead of active ones.
  archive: (id) => http.delete(`/clients/${id}`),
  restore: (id) => data(http.post(`/clients/${id}/restore`)),
  // Owner only; erases an archived client's invoices and payments for good.
  deletePermanently: (id) => http.delete(`/clients/${id}/permanent`),
  // Resolves to { email, temporaryPassword } - shown once
  resetPassword: (id) => body(http.post(`/clients/${id}/reset-password`)),
  // Bulk-create clients from an .xlsx / .csv file. Resolves to { message, imported, pastDueCount, clients: [...] }
  importFile: (file) => {
    const form = new FormData();
    form.append("file", file);
    return body(http.post("/clients/import", form));
  },
  // Resolves to { data: updatedClient, payment }
  recordPayment: (id, f) =>
    body(
      http.post(`/clients/${id}/payments`, {
        amount: f.amount,
        mode: f.mode,
        reference: f.reference || null,
        paid_at: f.paidAt || null,
      })
    ),
  // Add another property + installment plan to an existing client. Resolves to the updated client.
  addProperty: (id, f) =>
    data(
      http.post(`/clients/${id}/properties`, {
        property_name: f.propertyName,
        property_type: f.propertyType,
        total_price: f.totalPrice,
        monthly_amount: f.monthlyAmount,
        term_months: f.termMonths,
        first_due_date: f.firstDueDate,
        ...locationPayload(f),
      })
    ),
  // Resolves to [{ type, title, detail, date }] newest first.
  history: (id) => data(http.get(`/clients/${id}/history`)),
};

export const staffApi = {
  list: () => data(http.get("/staff")),
  // Resolves to { data: staff, temporaryPassword }
  create: (f) => body(http.post("/staff", { name: f.name, email: f.email })),
  update: (id, patch) => data(http.patch(`/staff/${id}`, patch)),
  remove: (id) => http.delete(`/staff/${id}`),
  // Resolves to { data: staff, temporaryPassword, emailed }
  resetPassword: (id) => body(http.post(`/staff/${id}/reset-password`)),
};

export const invoicesApi = {
  list: (params) => data(http.get("/invoices", { params })),
  get: (id) => data(http.get(`/invoices/${id}`)),
  notify: (id, kind) => data(http.post(`/invoices/${id}/notify`, { kind })),
};

export const paymentsApi = {
  list: (params) => data(http.get("/payments", { params })),
};

export const notificationsApi = {
  list: () => data(http.get("/notifications")),
  resend: (id) => data(http.post(`/notifications/${id}/resend`)),
};

export const reportsApi = {
  summary: () => data(http.get("/reports/summary")),
  exportXlsx: () => http.get("/reports/export", { responseType: "blob" }).then((res) => res.data),
};

// "Where you're signed in" (every role).
export const sessionsApi = {
  list: () => data(http.get("/sessions")),
  revoke: (id) => body(http.delete(`/sessions/${id}`)),
  revokeOthers: () => body(http.delete("/sessions")),
};

// Owner-only: announcement banner + payment instructions shown in the client portal.
export const settingsApi = {
  getPortal: () => data(http.get("/settings/portal")),
  // Send only the section being saved: { announcement: {...} } or { payment_instructions }.
  savePortal: (payload) => body(http.put("/settings/portal", payload)),
};

export const portalApi = {
  me: () => data(http.get("/portal/me")),
  // { announcement: { message, tone } | null, paymentInstructions }
  settings: () => data(http.get("/portal/settings")),
  notifications: () => data(http.get("/portal/notifications")),
};
