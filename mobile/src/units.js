export function toBaseQty(qty, selectedUnit, product) {
  const num = Number(qty || 0);
  if (!product || !selectedUnit || selectedUnit === product.unit) return num;
  if (product.sub_unit && selectedUnit === product.sub_unit && product.conversion_rate > 0) {
    return product.conversion_direction === 'sub_to_base'
      ? Number((num * product.conversion_rate).toFixed(3))
      : Number((num / product.conversion_rate).toFixed(3));
  }
  return num;
}

export function toSecondaryQty(baseQty, product) {
  if (!product || !product.sub_unit || !product.conversion_rate) return null;
  return product.conversion_direction === 'sub_to_base'
    ? Number((baseQty / product.conversion_rate).toFixed(4))
    : Number((baseQty * product.conversion_rate).toFixed(3));
}

export function calculateOrderTotals(lines, generalDiscountRate = 0) {
  const gen = Math.max(0, Math.min(100, Number(generalDiscountRate || 0)));
  let subtotal = 0;
  let discountTotal = 0;
  let taxableTotal = 0;
  let vatTotal = 0;

  for (const line of lines) {
    const baseQty = toBaseQty(line.quantity, line.unit, line.product);
    const gross = Number((baseQty * Number(line.product.sale_price)).toFixed(2));
    const lineDisc = Number((gross * (Number(line.discount_rate || 0) / 100)).toFixed(2));
    const afterLine = Number((gross - lineDisc).toFixed(2));
    const genDisc = Number((afterLine * (gen / 100)).toFixed(2));
    const taxable = Number((afterLine - genDisc).toFixed(2));
    const vat = Number((taxable * (Number(line.product.vat_rate || 20) / 100)).toFixed(2));

    subtotal += gross;
    discountTotal += lineDisc + genDisc;
    taxableTotal += taxable;
    vatTotal += vat;
  }

  return {
    subtotal: Number(subtotal.toFixed(2)),
    discount_total: Number(discountTotal.toFixed(2)),
    taxable_total: Number(taxableTotal.toFixed(2)),
    vat_total: Number(vatTotal.toFixed(2)),
    grand_total: Number((taxableTotal + vatTotal).toFixed(2)),
  };
}

export function generateUuid() {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
  });
}

export function formatMoney(val) {
  return Number(val || 0).toLocaleString('tr-TR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}
