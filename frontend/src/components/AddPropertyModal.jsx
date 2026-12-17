import React, { useEffect, useState } from "react";
import Modal from "./Modal.jsx";
import Button from "./Button.jsx";
import FormField from "./FormField.jsx";
import { useToast } from "./Toast.jsx";
import { PROPERTY_TYPES, calcMonthly } from "./ClientFormModal.jsx";
import { clientsApi } from "../api/services.js";
import { parseApiError } from "../api/http.js";

const EMPTY = {
  propertyName: "",
  propertyType: PROPERTY_TYPES[0],
  totalPrice: "",
  termMonths: "12",
  monthlyAmount: "",
  firstDueDate: "",
};

/** "Add another property" for an existing client. onSaved(updatedClient). */
export default function AddPropertyModal({ open, client, onClose, onSaved }) {
  const { addToast } = useToast();
  const [form, setForm] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (!open) return;
    setForm(EMPTY);
    setErrors({});
  }, [open]);

  const set = (field) => (e) => setForm({ ...form, [field]: e.target.value });

  // Price or term changed -> recalculate the monthly amount (still editable).
  const setPlanField = (field) => (e) => {
    const next = { ...form, [field]: e.target.value };
    next.monthlyAmount = calcMonthly(next.totalPrice, next.termMonths);
    setForm(next);
  };

  function validate() {
    const next = {};
    if (!form.propertyName.trim()) next.propertyName = "Property is required.";
    if (form.totalPrice === "" || Number(form.totalPrice) < 0) next.totalPrice = "Enter the total contract price.";
    if (!form.termMonths || Number(form.termMonths) < 1) next.termMonths = "Enter the number of months.";
    if (!form.monthlyAmount || Number(form.monthlyAmount) <= 0) next.monthlyAmount = "Monthly must be greater than 0.";
    if (!form.firstDueDate) next.firstDueDate = "Choose the first due date.";
    setErrors(next);
    return Object.keys(next).length === 0;
  }

  async function handleSubmit(e) {
    e?.preventDefault();
    if (!validate()) return;
    setSaving(true);
    try {
      const updated = await clientsApi.addProperty(client.id, form);
      onSaved?.(updated);
    } catch (err) {
      const { message, fields } = parseApiError(err);
      if (Object.keys(fields).length) setErrors(fields);
      else addToast(message, "error");
    } finally {
      setSaving(false);
    }
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={`Add another property for ${client?.name ?? ""}`}
      width="max-w-2xl"
      footer={
        <>
          <Button variant="ghost" onClick={onClose}>
            Cancel
          </Button>
          <Button onClick={handleSubmit} loading={saving}>
            Add property
          </Button>
        </>
      }
    >
      <form className="grid grid-cols-6 gap-x-3 gap-y-4" onSubmit={handleSubmit} noValidate>
        <FormField className="col-span-6" label="Property" placeholder="e.g. Lot 12, Sunview Heights" value={form.propertyName} onChange={set("propertyName")} error={errors.propertyName} />

        <FormField as="select" className="col-span-6 sm:col-span-3" label="Property type" value={form.propertyType} onChange={set("propertyType")} error={errors.propertyType}>
          {PROPERTY_TYPES.map((t) => (
            <option key={t}>{t}</option>
          ))}
        </FormField>
        <FormField className="col-span-6 sm:col-span-3" label="First due date" type="date" value={form.firstDueDate} onChange={set("firstDueDate")} error={errors.firstDueDate} />

        <FormField className="col-span-6 sm:col-span-2" label="Total price (₱)" type="number" min="0" step="0.01" inputMode="decimal" placeholder="Contract price" value={form.totalPrice} onChange={setPlanField("totalPrice")} error={errors.totalPrice} />
        <FormField className="col-span-6 sm:col-span-2" label="Term (months)" type="number" min="1" max="120" step="1" value={form.termMonths} onChange={setPlanField("termMonths")} error={errors.termMonths} />
        <FormField className="col-span-6 sm:col-span-2" label="Monthly (₱)" type="number" min="0" step="0.01" inputMode="decimal" placeholder="Auto-calculated" value={form.monthlyAmount} onChange={set("monthlyAmount")} error={errors.monthlyAmount} />
      </form>
    </Modal>
  );
}
