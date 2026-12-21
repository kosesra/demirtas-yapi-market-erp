import React, { useMemo, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  Modal,
  Alert,
  SafeAreaView,
  RefreshControl,
} from 'react-native';
import { COLORS, commonStyles, statusMeta } from '../theme';
import { calculateOrderTotals, formatMoney, generateUuid, toBaseQty, toSecondaryQty } from '../units';
import PickerModal from '../components/PickerModal';

export default function TradeScreen({
  user,
  customers,
  products,
  warehouses,
  tradeData,
  queue,
  isOnline,
  syncing,
  refreshing,
  apiFetch,
  onEnqueueOrder,
  onSyncNow,
  onRefresh,
}) {
  const role = user?.role;
  const canCreateOrder = role !== 'depo';
  const canShip = role === 'patron' || role === 'depo';
  const canApprove = role === 'patron';
  const canInvoiceAndCollect = role === 'patron' || role === 'muhasebe';

  const defaultTab = canCreateOrder ? 'new' : 'orders';
  const [tab, setTab] = useState(defaultTab);

  // Yeni Sipariş Durumu (Offline-First!)
  const [selectedCustomerId, setSelectedCustomerId] = useState(null);
  const [selectedWarehouseId, setSelectedWarehouseId] = useState(warehouses[0]?.id || null);
  const [selectedProductId, setSelectedProductId] = useState(null);
  const [selectedUnit, setSelectedUnit] = useState('');
  const [qtyInput, setQtyInput] = useState('');
  const [lineDiscInput, setLineDiscInput] = useState('0');
  const [generalDiscount, setGeneralDiscount] = useState('0');
  const [cart, setCart] = useState([]);
  const [busy, setBusy] = useState(false);

  // Kısmi Sevk Modal
  const [shipOrderModal, setShipOrderModal] = useState(null);
  const [shipInputs, setShipInputs] = useState({});
  const [shipUnits, setShipUnits] = useState({});

  // UBL-TR XML Modal
  const [xmlModal, setXmlModal] = useState(null);

  // Tahsilat Formu
  const [colCustomerId, setColCustomerId] = useState(null);
  const [colMethod, setColMethod] = useState('cash');
  const [colAmount, setColAmount] = useState('');
  const [colCheckDue, setColCheckDue] = useState('');
  const [colBankNo, setColBankNo] = useState('');
  const [colDesc, setColDesc] = useState('');

  const selectedCustomer = customers.find((c) => c.id === selectedCustomerId) || null;
  const selectedProduct = products.find((p) => p.id === selectedProductId) || null;
  const activeWarehouseId = selectedWarehouseId || warehouses[0]?.id || null;

  const customerOptions = useMemo(
    () =>
      customers.map((c) => ({
        value: c.id,
        label: `${c.code} — ${c.name}${c.is_blocked ? ' [BLOKE]' : ''}`,
        subtitle: `Bakiye: ${formatMoney(c.current_balance)} ${c.currency} | Limit: ${
          c.is_unlimited_risk ? 'Limitsiz' : c.risk_limit !== null ? `${formatMoney(c.risk_limit)} ${c.currency}` : '-'
        }`,
        danger: c.is_blocked,
      })),
    [customers]
  );

  const productOptions = useMemo(
    () =>
      products.map((p) => {
        const whStock = Number(p.warehouse_stocks?.[String(activeWarehouseId)] || 0);
        const sec = toSecondaryQty(whStock, p);
        return {
          value: p.id,
          label: `${p.code} — ${p.name}`,
          subtitle: `₺${formatMoney(p.sale_price)}/${p.unit} (%${p.vat_rate} KDV) | Depo Stok: ${whStock} ${p.unit}${
            sec !== null ? ` (${sec} ${p.sub_unit})` : ''
          }`,
        };
      }),
    [products, activeWarehouseId]
  );

  const warehouseOptions = useMemo(
    () => warehouses.map((w) => ({ value: w.id, label: w.name, subtitle: w.code })),
    [warehouses]
  );

  const totals = useMemo(() => calculateOrderTotals(cart, generalDiscount), [cart, generalDiscount]);
  const projectedBalance = selectedCustomer ? selectedCustomer.current_balance + totals.grand_total : 0;
  const exceedsRisk =
    selectedCustomer &&
    !selectedCustomer.is_unlimited_risk &&
    selectedCustomer.risk_limit !== null &&
    projectedBalance > selectedCustomer.risk_limit;

  function addCartLine() {
    if (!selectedProduct) return Alert.alert('Uyarı', 'Önce bir ürün seçin.');
    const qty = parseFloat(qtyInput.replace(',', '.'));
    if (!qty || qty <= 0) return Alert.alert('Uyarı', 'Geçerli bir miktar girin.');
    const unit = selectedUnit || selectedProduct.unit;
    setCart((prev) => [
      ...prev,
      {
        key: `${selectedProduct.id}-${Date.now()}`,
        product: selectedProduct,
        quantity: qty,
        unit,
        discount_rate: parseFloat(lineDiscInput || '0') || 0,
      },
    ]);
    setQtyInput('');
    setLineDiscInput('0');
  }

  async function submitNewOrder() {
    if (!selectedCustomer) return Alert.alert('Uyarı', 'Lütfen müşteri seçin.');
    if (selectedCustomer.is_blocked) {
      return Alert.alert('Bloke Cari', `Bu cari bloke edilmiştir (${selectedCustomer.notes || 'Konkordato/Kapalı'}). Sipariş açılamaz!`);
    }
    if (!activeWarehouseId) return Alert.alert('Uyarı', 'Çıkış deposu seçin.');
    if (!cart.length) return Alert.alert('Uyarı', 'Sepete en az bir ürün ekleyin.');

    const payload = {
      client_uuid: generateUuid(),
      account_id: selectedCustomer.id,
      warehouse_id: activeWarehouseId,
      general_discount_rate: parseFloat(generalDiscount || '0') || 0,
      items: cart.map((c) => ({
        product_id: c.product.id,
        quantity: c.quantity,
        unit: c.unit,
        discount_rate: c.discount_rate,
      })),
    };

    if (!isOnline) {
      await onEnqueueOrder(payload);
      setCart([]);
      Alert.alert('Çevrimdışı Kaydedildi', 'İnternet yok! Sipariş cihaz hafızasına alındı; bağlantı gelince otomatik gönderilecek.');
      return;
    }

    setBusy(true);
    try {
      const data = await apiFetch('/api/orders', { method: 'POST', body: JSON.stringify(payload) });
      setCart([]);
      Alert.alert('Başarılı', data.message || `Sipariş oluşturuldu (${data.order_no}).`);
      onRefresh();
    } catch (e) {
      if (e.isNetwork) {
        await onEnqueueOrder(payload);
        setCart([]);
        Alert.alert('Kuyruğa Alındı', 'Sunucuya ulaşılamadı, sipariş çevrimdışı kuyruğa kaydedildi.');
      } else {
        Alert.alert('Sipariş Hatası', e.message || 'Sipariş kaydedilemedi.');
      }
    } finally {
      setBusy(false);
    }
  }

  async function handleApprove(orderId) {
    setBusy(true);
    try {
      const res = await apiFetch(`/api/orders/${orderId}/approve`, { method: 'POST' });
      Alert.alert('Onaylandı', res.message || 'Sipariş onaylandı.');
      onRefresh();
    } catch (e) {
      Alert.alert('Hata', e.message);
    } finally {
      setBusy(false);
    }
  }

  async function handleReject(orderId) {
    setBusy(true);
    try {
      const res = await apiFetch(`/api/orders/${orderId}/reject`, {
        method: 'POST',
        body: JSON.stringify({ rejection_reason: 'Risk limiti aşımı nedeniyle Patron tarafından reddedildi.' }),
      });
      Alert.alert('Reddedildi', res.message || 'Sipariş reddedildi.');
      onRefresh();
    } catch (e) {
      Alert.alert('Hata', e.message);
    } finally {
      setBusy(false);
    }
  }

  function openShipModal(order) {
    const qtyMap = {};
    const unitMap = {};
    (order.items || []).forEach((it) => {
      if (Number(it.remaining_quantity) > 0) {
        qtyMap[it.id] = String(it.remaining_quantity);
        unitMap[it.id] = it.base_unit;
      }
    });
    setShipInputs(qtyMap);
    setShipUnits(unitMap);
    setShipOrderModal(order);
  }

  async function submitShipOrder() {
    if (!shipOrderModal) return;
    const ship_qty = {};
    const ship_unit = {};
    Object.keys(shipInputs).forEach((itemId) => {
      const v = parseFloat(String(shipInputs[itemId] || '0').replace(',', '.'));
      if (v > 0) {
        ship_qty[itemId] = v;
        ship_unit[itemId] = shipUnits[itemId];
      }
    });
    setBusy(true);
    try {
      const res = await apiFetch(`/api/orders/${shipOrderModal.id}/ship`, {
        method: 'POST',
        body: JSON.stringify({ ship_qty, ship_unit }),
      });
      Alert.alert('Sevk Edildi', res.message || 'İrsaliye oluşturuldu.');
      setShipOrderModal(null);
      onRefresh();
    } catch (e) {
      Alert.alert('Sevkiyat Hatası', e.message);
    } finally {
      setBusy(false);
    }
  }

  async function handleInvoice(waybillId) {
    setBusy(true);
    try {
      const res = await apiFetch(`/api/waybills/${waybillId}/invoice`, { method: 'POST' });
      Alert.alert('Fatura Kesildi', res.message || 'Fatura oluşturuldu.');
      onRefresh();
    } catch (e) {
      Alert.alert('Fatura Hatası', e.message);
    } finally {
      setBusy(false);
    }
  }

  async function openUblXml(invId) {
    setBusy(true);
    try {
      const res = await apiFetch(`/api/invoices/${invId}/ubl-xml`);
      setXmlModal(res);
    } catch (e) {
      Alert.alert('XML Hatası', e.message);
    } finally {
      setBusy(false);
    }
  }

  async function submitCollection() {
    if (!colCustomerId) return Alert.alert('Uyarı', 'Müşteri seçin.');
    const amt = parseFloat(colAmount.replace(',', '.'));
    if (!amt || amt <= 0) return Alert.alert('Uyarı', 'Geçerli tutar girin.');
    if (colMethod === 'check' && !colCheckDue.trim()) {
      return Alert.alert('Uyarı', 'Çek tahsilatı için vade tarihi (YYYY-AA-GG) zorunludur.');
    }
    setBusy(true);
    try {
      const res = await apiFetch('/api/collections', {
        method: 'POST',
        body: JSON.stringify({
          account_id: colCustomerId,
          method: colMethod,
          amount: amt,
          collection_date: new Date().toISOString().slice(0, 10),
          check_due_date: colMethod === 'check' ? colCheckDue.trim() : null,
          check_bank_no: colBankNo,
          description: colDesc,
        }),
      });
      Alert.alert('Tahsilat Kaydedildi', res.message || 'Tahsilat işlendi.');
      setColAmount('');
      setColCheckDue('');
      setColBankNo('');
      setColDesc('');
      onRefresh();
    } catch (e) {
      Alert.alert('Tahsilat Hatası', e.message);
    } finally {
      setBusy(false);
    }
  }

  const orders = tradeData?.orders || [];
  const waybills = tradeData?.waybills || [];
  const invoices = tradeData?.invoices || [];
  const collections = tradeData?.collections || [];

  const tabs = [];
  if (canCreateOrder) tabs.push(['new', '1. Yeni Sipariş']);
  tabs.push(['orders', `2. Siparişler (${orders.length})`]);
  tabs.push(['invoices', `3. İrsaliye & Fatura`]);
  if (canInvoiceAndCollect) tabs.push(['collections', '4. Tahsilat & Çek']);

  return (
    <View style={commonStyles.screen}>
      {/* Üst Sekmeler (Web /trade 4 bölümü birebir) */}
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={{ maxHeight: 48, backgroundColor: '#fff', borderBottomWidth: 1, borderBottomColor: COLORS.border }}
        contentContainerStyle={{ paddingHorizontal: 10, alignItems: 'center', gap: 6 }}
      >
        {tabs.map(([k, lbl]) => (
          <TouchableOpacity
            key={k}
            style={[commonStyles.pill, tab === k && commonStyles.pillActive, { marginBottom: 0 }]}
            onPress={() => setTab(k)}
          >
            <Text style={tab === k ? commonStyles.pillTextActive : commonStyles.pillText}>{lbl}</Text>
          </TouchableOpacity>
        ))}
      </ScrollView>

      <ScrollView
        contentContainerStyle={commonStyles.scroll}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
      >
        {/* Çevrimdışı / Kuyruk Durum Çubuğu */}
        <View
          style={{
            backgroundColor: isOnline ? COLORS.successSoft : COLORS.amberSoft,
            borderRadius: 8,
            padding: 10,
            marginBottom: 10,
            flexDirection: 'row',
            justifyContent: 'space-between',
            alignItems: 'center',
          }}
        >
          <Text style={{ fontSize: 12, fontWeight: '700', color: COLORS.navy, flex: 1 }}>
            {isOnline
              ? '🟢 Çevrimiçi — Siparişler anında sunucuya iletilir.'
              : '🟠 Çevrimdışı Mod — Sipariş cihazda saklanır, internet gelince otomatik gider.'}
          </Text>
          {queue.length > 0 && isOnline && (
            <TouchableOpacity
              onPress={onSyncNow}
              disabled={syncing}
              style={{ backgroundColor: COLORS.amber, paddingHorizontal: 10, paddingVertical: 5, borderRadius: 6 }}
            >
              <Text style={{ color: '#fff', fontWeight: '700', fontSize: 11 }}>
                {syncing ? 'Gönderiliyor...' : `Gönder (${queue.length})`}
              </Text>
            </TouchableOpacity>
          )}
        </View>

        {/* TAB 1: YENİ SİPARİŞ (OFFLINE-FIRST) */}
        {tab === 'new' && canCreateOrder && (
          <>
            <View style={commonStyles.card}>
              <View style={commonStyles.cardHeaderDark}>
                <Text style={commonStyles.cardHeaderTitle}>Yeni Sipariş (Birim & Risk Hesaplı)</Text>
                <View style={{ backgroundColor: COLORS.amberBright, paddingHorizontal: 7, paddingVertical: 2, borderRadius: 4 }}>
                  <Text style={{ fontSize: 10, fontWeight: '800', color: COLORS.navy }}>Canlı Hesap</Text>
                </View>
              </View>

              <PickerModal
                label="Müşteri (Açılır Arama Listesi)"
                placeholder="Müşteri seçin..."
                items={customerOptions}
                selectedValue={selectedCustomerId}
                selectedLabel={selectedCustomer ? `${selectedCustomer.code} — ${selectedCustomer.name}` : ''}
                onSelect={setSelectedCustomerId}
              />

              {selectedCustomer && (
                <View
                  style={{
                    padding: 10,
                    borderRadius: 8,
                    marginBottom: 8,
                    backgroundColor: selectedCustomer.is_blocked
                      ? COLORS.dangerSoft
                      : exceedsRisk
                      ? COLORS.amberSoft
                      : COLORS.infoSoft,
                  }}
                >
                  <Text style={{ fontSize: 12, fontWeight: '700', color: COLORS.navy }}>
                    {selectedCustomer.is_blocked
                      ? `⛔ BLOKE CARİ: ${selectedCustomer.notes || 'Konkordato/Kapalı'}. Sipariş açılamaz!`
                      : exceedsRisk
                      ? `⚠️ RİSK LİMİTİ AŞIMI! Mevcut: ₺${formatMoney(selectedCustomer.current_balance)} | Limit: ₺${formatMoney(
                          selectedCustomer.risk_limit
                        )} | Sonrası: ₺${formatMoney(projectedBalance)}. PATRON ONAYINA düşecek.`
                      : `✅ Mevcut Bakiye: ₺${formatMoney(selectedCustomer.current_balance)} | Sipariş Sonrası: ₺${formatMoney(
                          projectedBalance
                        )}`}
                  </Text>
                </View>
              )}

              <PickerModal
                label="Çıkış Deposu"
                items={warehouseOptions}
                selectedValue={activeWarehouseId}
                selectedLabel={warehouses.find((w) => w.id === activeWarehouseId)?.name || ''}
                onSelect={setSelectedWarehouseId}
                searchable={false}
              />

              <PickerModal
                label="Ürün Ekle (Açılır Arama Listesi)"
                placeholder="Ürün ara ve seç..."
                items={productOptions}
                selectedValue={selectedProductId}
                selectedLabel={selectedProduct ? `${selectedProduct.code} — ${selectedProduct.name}` : ''}
                onSelect={(val) => {
                  setSelectedProductId(val);
                  const found = products.find((p) => p.id === val);
                  if (found) setSelectedUnit(found.unit);
                }}
              />

              {selectedProduct && (
                <View
                  style={{
                    backgroundColor: '#f8fafc',
                    padding: 10,
                    borderRadius: 8,
                    borderWidth: 1,
                    borderColor: COLORS.inputBorder,
                    marginBottom: 10,
                  }}
                >
                  <Text style={commonStyles.label}>
                    Birim ({selectedProduct.unit_relation || `Ana Birim: ${selectedProduct.unit}`})
                  </Text>
                  <View style={commonStyles.pillRow}>
                    {[selectedProduct.unit, selectedProduct.sub_unit].filter(Boolean).map((u) => (
                      <TouchableOpacity
                        key={u}
                        style={[commonStyles.pill, selectedUnit === u && commonStyles.pillActive]}
                        onPress={() => setSelectedUnit(u)}
                      >
                        <Text style={selectedUnit === u ? commonStyles.pillTextActive : commonStyles.pillText}>{u}</Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                  <View style={{ flexDirection: 'row', gap: 8 }}>
                    <TextInput
                      style={[commonStyles.input, { flex: 1 }]}
                      placeholder={`Miktar (${selectedUnit || selectedProduct.unit})`}
                      keyboardType="decimal-pad"
                      value={qtyInput}
                      onChangeText={setQtyInput}
                    />
                    <TextInput
                      style={[commonStyles.input, { width: 92 }]}
                      placeholder="İsk. %"
                      keyboardType="decimal-pad"
                      value={lineDiscInput}
                      onChangeText={setLineDiscInput}
                    />
                  </View>
                  {Number(qtyInput) > 0 && (
                    <Text style={{ color: COLORS.info, fontWeight: '700', fontSize: 12, marginBottom: 8 }}>
                      ➜ {qtyInput} {selectedUnit || selectedProduct.unit} ={' '}
                      {toBaseQty(qtyInput, selectedUnit || selectedProduct.unit, selectedProduct)} {selectedProduct.unit}
                    </Text>
                  )}
                  <TouchableOpacity style={commonStyles.amberBtn} onPress={addCartLine}>
                    <Text style={commonStyles.btnText}>+ Sipariş Kalemi Ekle</Text>
                  </TouchableOpacity>
                </View>
              )}

              {/* Sepet Özeti */}
              {cart.length > 0 && (
                <View style={{ borderTopWidth: 1, borderTopColor: COLORS.border, paddingTop: 10 }}>
                  <Text style={commonStyles.sectionTitle}>Sipariş Kalemleri ({cart.length})</Text>
                  {cart.map((c) => (
                    <View key={c.key} style={[commonStyles.row, { flexDirection: 'row', alignItems: 'center' }]}>
                      <View style={{ flex: 1 }}>
                        <Text style={commonStyles.rowTitle}>{c.product.name}</Text>
                        <Text style={commonStyles.rowSub}>
                          {c.quantity} {c.unit} ({toBaseQty(c.quantity, c.unit, c.product)} {c.product.unit}) • İsk %{c.discount_rate} • KDV %{c.product.vat_rate}
                        </Text>
                      </View>
                      <TouchableOpacity onPress={() => setCart((p) => p.filter((x) => x.key !== c.key))}>
                        <Text style={{ color: COLORS.danger, fontWeight: '800' }}>Sil</Text>
                      </TouchableOpacity>
                    </View>
                  ))}
                </View>
              )}

              <Text style={commonStyles.label}>Genel İskonto (%)</Text>
              <TextInput
                style={commonStyles.input}
                keyboardType="decimal-pad"
                value={generalDiscount}
                onChangeText={setGeneralDiscount}
              />

              <Text style={commonStyles.rowSub}>
                Ara Toplam: ₺{formatMoney(totals.subtotal)} | İskonto: ₺{formatMoney(totals.discount_total)} | KDV: ₺
                {formatMoney(totals.vat_total)}
              </Text>
              <Text style={{ fontSize: 18, fontWeight: '800', color: COLORS.navy, marginVertical: 8 }}>
                GENEL TOPLAM: ₺{formatMoney(totals.grand_total)}
              </Text>

              <TouchableOpacity style={commonStyles.primaryBtn} onPress={submitNewOrder} disabled={busy}>
                <Text style={commonStyles.btnText}>
                  {busy ? 'İşleniyor...' : isOnline ? 'Siparişi Kaydet' : 'Çevrimdışı Kaydet (Kuyruğa Al)'}
                </Text>
              </TouchableOpacity>
            </View>

            {queue.length > 0 && (
              <View style={commonStyles.card}>
                <Text style={commonStyles.sectionTitle}>Çevrimdışı Bekleyen Kuyruk ({queue.length})</Text>
                {queue.map((q) => (
                  <View key={q.client_uuid} style={[commonStyles.row, { backgroundColor: COLORS.amberSoft, padding: 8, borderRadius: 6, marginBottom: 4 }]}>
                    <Text style={commonStyles.rowTitle}>🟠 {q.items.length} kalem sipariş bekliyor</Text>
                    <Text style={commonStyles.rowSub}>UUID: {q.client_uuid.slice(0, 8)}... — Bağlantıda otomatik gönderilecek</Text>
                  </View>
                ))}
              </View>
            )}
          </>
        )}

        {/* TAB 2: SİPARİŞLER & KISMİ SEVKİYAT */}
        {tab === 'orders' && (
          <View style={commonStyles.card}>
            <Text style={commonStyles.sectionTitle}>Siparişler & Kısmi Sevkiyat</Text>
            {orders.length === 0 ? (
              <Text style={commonStyles.emptyText}>Sipariş bulunamadı.</Text>
            ) : (
              orders.map((o) => {
                const st = statusMeta(o.status);
                return (
                  <View key={o.id} style={commonStyles.row}>
                    <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
                      <Text style={commonStyles.rowTitle}>{o.order_no}</Text>
                      <View style={[commonStyles.badge, { backgroundColor: st.bg }]}>
                        <Text style={[commonStyles.badgeText, { color: st.fg }]}>{st.label}</Text>
                      </View>
                    </View>
                    <Text style={commonStyles.rowSub}>
                      {o.account_name} • {o.warehouse_name} • ₺{formatMoney(o.grand_total)}
                    </Text>
                    {(o.items || []).map((it) => (
                      <Text key={it.id} style={{ fontSize: 11.5, color: '#334155', marginTop: 2 }}>
                        • {it.product_name}: {it.quantity} {it.base_unit} (Sevk: {it.shipped_quantity} | Kalan: {it.remaining_quantity})
                      </Text>
                    ))}
                    <View style={{ flexDirection: 'row', gap: 8, marginTop: 8 }}>
                      {canApprove && o.status === 'pending_approval' && (
                        <>
                          <TouchableOpacity style={[commonStyles.successBtn, { flex: 1 }]} onPress={() => handleApprove(o.id)}>
                            <Text style={commonStyles.btnText}>Onayla</Text>
                          </TouchableOpacity>
                          <TouchableOpacity style={[commonStyles.dangerBtn, { flex: 1 }]} onPress={() => handleReject(o.id)}>
                            <Text style={commonStyles.btnText}>Reddet</Text>
                          </TouchableOpacity>
                        </>
                      )}
                      {canShip && (o.status === 'approved' || o.status === 'partially_shipped') && (
                        <TouchableOpacity style={[commonStyles.amberBtn, { flex: 1 }]} onPress={() => openShipModal(o)}>
                          <Text style={commonStyles.btnText}>İrsaliye Kes & Kısmi Sevk</Text>
                        </TouchableOpacity>
                      )}
                    </View>
                  </View>
                );
              })
            )}
          </View>
        )}

        {/* TAB 3: İRSALİYELER & FATURALAR (UBL-TR XML) */}
        {tab === 'invoices' && (
          <>
            <View style={commonStyles.card}>
              <Text style={commonStyles.sectionTitle}>İrsaliyeler ({waybills.length})</Text>
              {waybills.length === 0 ? (
                <Text style={commonStyles.emptyText}>İrsaliye kaydı yok.</Text>
              ) : (
                waybills.map((w) => (
                  <View key={w.id} style={commonStyles.row}>
                    <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
                      <Text style={commonStyles.rowTitle}>
                        {w.waybill_no} ({w.order_no})
                      </Text>
                      <Text style={commonStyles.rowSub}>{w.shipment_date}</Text>
                    </View>
                    <Text style={commonStyles.rowSub}>{w.account_name}</Text>
                    {w.is_invoiced ? (
                      <Text style={{ color: COLORS.success, fontWeight: '700', fontSize: 12, marginTop: 4 }}>
                        ✓ Faturalandı ({w.invoice_no})
                      </Text>
                    ) : (
                      canInvoiceAndCollect && (
                        <TouchableOpacity
                          style={[commonStyles.primaryBtn, { marginTop: 6, paddingVertical: 8 }]}
                          onPress={() => handleInvoice(w.id)}
                        >
                          <Text style={commonStyles.btnText}>Fatura Kes</Text>
                        </TouchableOpacity>
                      )
                    )}
                  </View>
                ))
              )}
            </View>

            <View style={commonStyles.card}>
              <Text style={commonStyles.sectionTitle}>Kesilen Faturalar & GİB UBL-TR 1.2 XML ({invoices.length})</Text>
              {invoices.length === 0 ? (
                <Text style={commonStyles.emptyText}>Fatura kaydı yok.</Text>
              ) : (
                invoices.map((inv) => (
                  <View key={inv.id} style={commonStyles.row}>
                    <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                      <Text style={commonStyles.rowTitle}>{inv.invoice_no}</Text>
                      <Text style={{ fontWeight: '800', color: COLORS.navy }}>₺{formatMoney(inv.grand_total)}</Text>
                    </View>
                    <Text style={commonStyles.rowSub}>
                      {inv.account_name} • Tarih: {inv.invoice_date} • Vade: {inv.due_date}
                    </Text>
                    {canInvoiceAndCollect && (
                      <TouchableOpacity
                        style={[commonStyles.navyBtn, { marginTop: 6, paddingVertical: 8 }]}
                        onPress={() => openUblXml(inv.id)}
                      >
                        <Text style={commonStyles.btnText}>GİB UBL-TR 1.2 XML Görüntüle</Text>
                      </TouchableOpacity>
                    )}
                  </View>
                ))
              )}
            </View>
          </>
        )}

        {/* TAB 4: TAHSİLAT & ÇEK VADESİ */}
        {tab === 'collections' && canInvoiceAndCollect && (
          <>
            <View style={commonStyles.card}>
              <View style={[commonStyles.cardHeaderDark, { backgroundColor: COLORS.success }]}>
                <Text style={commonStyles.cardHeaderTitle}>Tahsilat Girişi & Çek Vadesi</Text>
              </View>
              <PickerModal
                label="Müşteri"
                placeholder="Müşteri seçin..."
                items={customerOptions}
                selectedValue={colCustomerId}
                selectedLabel={customers.find((c) => c.id === colCustomerId)?.name || ''}
                onSelect={setColCustomerId}
              />
              <Text style={commonStyles.label}>Tahsilat Yöntemi</Text>
              <View style={commonStyles.pillRow}>
                {[
                  ['cash', 'Nakit'],
                  ['bank_transfer', 'Havale/EFT'],
                  ['credit_card', 'Kredi Kartı'],
                  ['check', 'Çek'],
                ].map(([k, lbl]) => (
                  <TouchableOpacity
                    key={k}
                    style={[commonStyles.pill, colMethod === k && commonStyles.pillActive]}
                    onPress={() => setColMethod(k)}
                  >
                    <Text style={colMethod === k ? commonStyles.pillTextActive : commonStyles.pillText}>{lbl}</Text>
                  </TouchableOpacity>
                ))}
              </View>
              <TextInput
                style={commonStyles.input}
                placeholder="Tutar (₺)"
                keyboardType="decimal-pad"
                value={colAmount}
                onChangeText={setColAmount}
              />
              {colMethod === 'check' && (
                <TextInput
                  style={commonStyles.input}
                  placeholder="Çek Vade Tarihi (YYYY-AA-GG, örn: 2027-01-15)"
                  value={colCheckDue}
                  onChangeText={setColCheckDue}
                />
              )}
              <TextInput
                style={commonStyles.input}
                placeholder="Banka / Çek No / Referans (opsiyonel)"
                value={colBankNo}
                onChangeText={setColBankNo}
              />
              <TextInput
                style={commonStyles.input}
                placeholder="Açıklama (opsiyonel)"
                value={colDesc}
                onChangeText={setColDesc}
              />
              <TouchableOpacity style={commonStyles.successBtn} onPress={submitCollection} disabled={busy}>
                <Text style={commonStyles.btnText}>{busy ? 'İşleniyor...' : 'Tahsilatı İşle'}</Text>
              </TouchableOpacity>
            </View>

            <View style={commonStyles.card}>
              <Text style={commonStyles.sectionTitle}>Son Tahsilatlar & Çekler</Text>
              {collections.length === 0 ? (
                <Text style={commonStyles.emptyText}>Tahsilat kaydı yok.</Text>
              ) : (
                collections.map((c) => (
                  <View key={c.id} style={commonStyles.row}>
                    <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                      <Text style={commonStyles.rowTitle}>
                        {c.receipt_no} — {c.account_name}
                      </Text>
                      <Text style={{ fontWeight: '800', color: COLORS.success }}>₺{formatMoney(c.amount)}</Text>
                    </View>
                    <Text style={commonStyles.rowSub}>
                      Yöntem: {c.method} • Tarih: {c.collection_date}
                      {c.check_due_date ? ` • Çek Vadesi: ${c.check_due_date}` : ''}
                    </Text>
                  </View>
                ))
              )}
            </View>
          </>
        )}
      </ScrollView>

      {/* Kısmi Sevkiyat Modal */}
      <Modal visible={Boolean(shipOrderModal)} animationType="slide" onRequestClose={() => setShipOrderModal(null)}>
        <SafeAreaView style={commonStyles.screen}>
          <View style={{ backgroundColor: COLORS.navy, padding: 14, flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ color: '#fff', fontWeight: '800' }}>Kısmi Sevk — {shipOrderModal?.order_no}</Text>
            <TouchableOpacity onPress={() => setShipOrderModal(null)}>
              <Text style={{ color: '#fbbf24', fontWeight: '700' }}>✕ Kapat</Text>
            </TouchableOpacity>
          </View>
          <ScrollView contentContainerStyle={commonStyles.scroll}>
            <View style={commonStyles.card}>
              {(shipOrderModal?.items || [])
                .filter((it) => Number(it.remaining_quantity) > 0)
                .map((it) => (
                  <View key={it.id} style={commonStyles.row}>
                    <Text style={commonStyles.rowTitle}>{it.product_name}</Text>
                    <Text style={commonStyles.rowSub}>
                      Kalan: {it.remaining_quantity} {it.base_unit} {it.unit_relation ? `(${it.unit_relation})` : ''}
                    </Text>
                    <View style={[commonStyles.pillRow, { marginTop: 6 }]}>
                      {[it.base_unit, it.sub_unit].filter(Boolean).map((u) => (
                        <TouchableOpacity
                          key={u}
                          style={[commonStyles.pill, shipUnits[it.id] === u && commonStyles.pillActive]}
                          onPress={() => setShipUnits((p) => ({ ...p, [it.id]: u }))}
                        >
                          <Text style={shipUnits[it.id] === u ? commonStyles.pillTextActive : commonStyles.pillText}>{u}</Text>
                        </TouchableOpacity>
                      ))}
                    </View>
                    <TextInput
                      style={commonStyles.input}
                      keyboardType="decimal-pad"
                      value={shipInputs[it.id] || ''}
                      onChangeText={(v) => setShipInputs((p) => ({ ...p, [it.id]: v }))}
                      placeholder={`Sevk miktarı (${shipUnits[it.id] || it.base_unit})`}
                    />
                  </View>
                ))}
              <TouchableOpacity style={commonStyles.amberBtn} onPress={submitShipOrder} disabled={busy}>
                <Text style={commonStyles.btnText}>{busy ? 'Sevk Ediliyor...' : 'İrsaliyeyi Oluştur ve Sevk Et'}</Text>
              </TouchableOpacity>
            </View>
          </ScrollView>
        </SafeAreaView>
      </Modal>

      {/* UBL-TR 1.2 XML Önizleme Modal */}
      <Modal visible={Boolean(xmlModal)} animationType="slide" onRequestClose={() => setXmlModal(null)}>
        <SafeAreaView style={commonStyles.screen}>
          <View style={{ backgroundColor: COLORS.navy, padding: 14, flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ color: '#fff', fontWeight: '800' }}>GİB UBL-TR 1.2 — {xmlModal?.invoice_no}</Text>
            <TouchableOpacity onPress={() => setXmlModal(null)}>
              <Text style={{ color: '#fbbf24', fontWeight: '700' }}>✕ Kapat</Text>
            </TouchableOpacity>
          </View>
          <ScrollView contentContainerStyle={commonStyles.scroll}>
            <View style={commonStyles.card}>
              <Text style={{ fontFamily: 'monospace', fontSize: 10.5, color: '#0f172a' }} selectable>
                {xmlModal?.xml}
              </Text>
            </View>
          </ScrollView>
        </SafeAreaView>
      </Modal>
    </View>
  );
}
