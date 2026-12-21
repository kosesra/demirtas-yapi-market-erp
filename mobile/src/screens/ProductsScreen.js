import React, { useMemo, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  FlatList,
  Modal,
  ScrollView,
  Alert,
  ActivityIndicator,
  SafeAreaView,
} from 'react-native';
import { COLORS, commonStyles } from '../theme';
import { formatMoney, toBaseQty, toSecondaryQty } from '../units';
import PickerModal from '../components/PickerModal';

export default function ProductsScreen({ products, warehouses, user, apiFetch, isOnline, onRefresh }) {
  const [search, setSearch] = useState('');
  const [criticalOnly, setCriticalOnly] = useState(false);

  // Transfer Modal
  const [transferOpen, setTransferOpen] = useState(false);
  const [trProdId, setTrProdId] = useState(null);
  const [trFromWh, setTrFromWh] = useState(warehouses[0]?.id || null);
  const [trToWh, setTrToWh] = useState(warehouses[1]?.id || warehouses[0]?.id || null);
  const [trQty, setTrQty] = useState('');
  const [trUnit, setTrUnit] = useState('');
  const [trDesc, setTrDesc] = useState('');

  // Adjust Modal
  const [adjustOpen, setAdjustOpen] = useState(false);
  const [adjProdId, setAdjProdId] = useState(null);
  const [adjWh, setAdjWh] = useState(warehouses[0]?.id || null);
  const [adjType, setAdjType] = useState('purchase');
  const [adjQty, setAdjQty] = useState('');
  const [adjUnit, setAdjUnit] = useState('');
  const [adjDesc, setAdjDesc] = useState('');

  const [submitting, setSubmitting] = useState(false);
  const [movModal, setMovModal] = useState(null);
  const [movLoading, setMovLoading] = useState(false);

  const canManageStock = user?.role === 'patron' || user?.role === 'depo';

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return products
      .filter((p) => {
        if (criticalOnly && Number(p.total_stock || 0) > Number(p.critical_stock || 0)) return false;
        if (!q) return true;
        return (
          String(p.name).toLowerCase().includes(q) ||
          String(p.code).toLowerCase().includes(q) ||
          String(p.category || '').toLowerCase().includes(q)
        );
      })
      .slice(0, 120);
  }, [products, search, criticalOnly]);

  const productOptions = useMemo(
    () =>
      products.map((p) => ({
        value: p.id,
        label: `${p.code} — ${p.name}`,
        subtitle: `Toplam: ${p.total_stock} ${p.unit}${p.unit_relation ? ` | ${p.unit_relation}` : ''}`,
      })),
    [products]
  );

  const warehouseOptions = useMemo(
    () => warehouses.map((w) => ({ value: w.id, label: w.name, subtitle: w.code })),
    [warehouses]
  );

  const trProduct = products.find((p) => p.id === trProdId);
  const adjProduct = products.find((p) => p.id === adjProdId);

  async function openMovements(prod) {
    setMovModal({ product: prod, movements: [], current_total: prod.total_stock });
    if (!isOnline) return;
    setMovLoading(true);
    try {
      const data = await apiFetch(`/api/products/${prod.id}/movements`);
      setMovModal(data);
    } catch (e) {
      Alert.alert('Hata', e.message || 'Hareketler yüklenemedi.');
    } finally {
      setMovLoading(false);
    }
  }

  async function submitTransfer() {
    if (!trProduct) return Alert.alert('Uyarı', 'Ürün seçin.');
    if (!trFromWh || !trToWh || trFromWh === trToWh) return Alert.alert('Uyarı', 'Farklı kaynak ve hedef depo seçin.');
    const qty = parseFloat(trQty.replace(',', '.'));
    if (!qty || qty <= 0) return Alert.alert('Uyarı', 'Geçerli miktar girin.');
    setSubmitting(true);
    try {
      const res = await apiFetch('/api/products/transfer', {
        method: 'POST',
        body: JSON.stringify({
          product_id: trProduct.id,
          from_warehouse_id: trFromWh,
          to_warehouse_id: trToWh,
          quantity: qty,
          unit: trUnit || trProduct.unit,
          description: trDesc,
        }),
      });
      Alert.alert('Başarılı', res.message || 'Transfer tamamlandı.');
      setTransferOpen(false);
      setTrQty('');
      setTrDesc('');
      onRefresh();
    } catch (e) {
      Alert.alert('Transfer Hatası', e.message || 'Transfer yapılamadı.');
    } finally {
      setSubmitting(false);
    }
  }

  async function submitAdjust() {
    if (!adjProduct) return Alert.alert('Uyarı', 'Ürün seçin.');
    const qty = parseFloat(adjQty.replace(',', '.'));
    if (!qty || qty <= 0) return Alert.alert('Uyarı', 'Geçerli miktar girin.');
    setSubmitting(true);
    try {
      const res = await apiFetch('/api/products/adjust', {
        method: 'POST',
        body: JSON.stringify({
          product_id: adjProduct.id,
          warehouse_id: adjWh,
          type: adjType,
          quantity: qty,
          unit: adjUnit || adjProduct.unit,
          description: adjDesc,
        }),
      });
      Alert.alert('Başarılı', res.message || 'Stok hareketi işlendi.');
      setAdjustOpen(false);
      setAdjQty('');
      setAdjDesc('');
      onRefresh();
    } catch (e) {
      Alert.alert('Stok Hatası', e.message || 'İşlem yapılamadı.');
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <View style={commonStyles.screen}>
      <View style={{ padding: 12, paddingBottom: 4 }}>
        <TextInput
          style={commonStyles.input}
          placeholder="Ürün adı, kodu veya kategori ara..."
          placeholderTextColor={COLORS.muted}
          value={search}
          onChangeText={setSearch}
        />
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 8 }}>
          <TouchableOpacity
            style={[commonStyles.pill, !criticalOnly && commonStyles.pillActive]}
            onPress={() => setCriticalOnly(false)}
          >
            <Text style={!criticalOnly ? commonStyles.pillTextActive : commonStyles.pillText}>
              Tüm Ürünler ({products.length})
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={[commonStyles.pill, criticalOnly && { backgroundColor: COLORS.danger }]}
            onPress={() => setCriticalOnly(true)}
          >
            <Text style={criticalOnly ? commonStyles.pillTextActive : commonStyles.pillText}>Kritik Stok</Text>
          </TouchableOpacity>
          {canManageStock && isOnline && (
            <>
              <TouchableOpacity
                style={[commonStyles.pill, { backgroundColor: COLORS.navy }]}
                onPress={() => {
                  if (!trFromWh && warehouses[0]) setTrFromWh(warehouses[0].id);
                  if (!trToWh && warehouses[1]) setTrToWh(warehouses[1].id);
                  setTransferOpen(true);
                }}
              >
                <Text style={commonStyles.pillTextActive}>⇄ Depo Transfer</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[commonStyles.pill, { backgroundColor: COLORS.success }]}
                onPress={() => {
                  if (!adjWh && warehouses[0]) setAdjWh(warehouses[0].id);
                  setAdjustOpen(true);
                }}
              >
                <Text style={commonStyles.pillTextActive}>± Stok Giriş/Sayım</Text>
              </TouchableOpacity>
            </>
          )}
        </View>
      </View>

      <FlatList
        data={filtered}
        keyExtractor={(p) => String(p.id)}
        contentContainerStyle={{ paddingHorizontal: 12, paddingBottom: 30 }}
        ListEmptyComponent={<Text style={commonStyles.emptyText}>Ürün bulunamadı.</Text>}
        renderItem={({ item }) => {
          const isCrit = Number(item.total_stock || 0) <= Number(item.critical_stock || 0);
          return (
            <TouchableOpacity style={commonStyles.card} onPress={() => openMovements(item)} activeOpacity={0.75}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' }}>
                <View style={{ flex: 1, marginRight: 8 }}>
                  <Text style={commonStyles.rowTitle}>
                    {item.code} — {item.name}
                  </Text>
                  <Text style={commonStyles.rowSub}>
                    {item.category || 'Genel'} • ₺{formatMoney(item.sale_price)}/{item.unit} (%{item.vat_rate} KDV)
                  </Text>
                  {item.unit_relation ? (
                    <Text style={{ fontSize: 11, color: COLORS.info, fontWeight: '700', marginTop: 2 }}>
                      Birim: {item.unit_relation}
                    </Text>
                  ) : null}
                </View>
                <View style={[commonStyles.badge, { backgroundColor: isCrit ? COLORS.dangerSoft : COLORS.successSoft }]}>
                  <Text style={[commonStyles.badgeText, { color: isCrit ? COLORS.danger : COLORS.success }]}>
                    {item.total_stock} {item.unit}
                  </Text>
                </View>
              </View>

              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 8 }}>
                {warehouses.map((w) => {
                  const qty = Number(item.warehouse_stocks?.[String(w.id)] || 0);
                  const sec = toSecondaryQty(qty, item);
                  return (
                    <View
                      key={w.id}
                      style={{
                        backgroundColor: '#f8fafc',
                        borderWidth: 1,
                        borderColor: COLORS.border,
                        borderRadius: 6,
                        paddingHorizontal: 8,
                        paddingVertical: 4,
                      }}
                    >
                      <Text style={{ fontSize: 11, fontWeight: '700', color: COLORS.navy }}>
                        {w.name}: {qty} {item.unit}
                        {sec !== null ? ` (${sec} ${item.sub_unit})` : ''}
                      </Text>
                    </View>
                  );
                })}
              </View>
            </TouchableOpacity>
          );
        }}
      />

      {/* Depolar Arası Transfer Modal */}
      <Modal visible={transferOpen} animationType="slide" onRequestClose={() => setTransferOpen(false)}>
        <SafeAreaView style={commonStyles.screen}>
          <View style={{ backgroundColor: COLORS.navy, padding: 14, flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ color: '#fff', fontWeight: '800', fontSize: 15 }}>⇄ Depolar Arası Stok Transferi</Text>
            <TouchableOpacity onPress={() => setTransferOpen(false)}>
              <Text style={{ color: '#fbbf24', fontWeight: '700' }}>✕ Kapat</Text>
            </TouchableOpacity>
          </View>
          <ScrollView contentContainerStyle={commonStyles.scroll}>
            <View style={commonStyles.card}>
              <PickerModal
                label="Ürün Seçin"
                placeholder="Ürün ara ve seç..."
                items={productOptions}
                selectedValue={trProdId}
                selectedLabel={trProduct ? `${trProduct.code} — ${trProduct.name}` : ''}
                onSelect={(val) => {
                  setTrProdId(val);
                  const found = products.find((p) => p.id === val);
                  if (found) setTrUnit(found.unit);
                }}
              />
              <PickerModal
                label="Kaynak Depo"
                items={warehouseOptions}
                selectedValue={trFromWh}
                selectedLabel={warehouses.find((w) => w.id === trFromWh)?.name || ''}
                onSelect={setTrFromWh}
                searchable={false}
              />
              <PickerModal
                label="Hedef Depo"
                items={warehouseOptions}
                selectedValue={trToWh}
                selectedLabel={warehouses.find((w) => w.id === trToWh)?.name || ''}
                onSelect={setTrToWh}
                searchable={false}
              />
              {trProduct && (
                <>
                  <Text style={commonStyles.label}>
                    Birim ({trProduct.unit_relation || trProduct.unit})
                  </Text>
                  <View style={commonStyles.pillRow}>
                    {[trProduct.unit, trProduct.sub_unit].filter(Boolean).map((u) => (
                      <TouchableOpacity
                        key={u}
                        style={[commonStyles.pill, trUnit === u && commonStyles.pillActive]}
                        onPress={() => setTrUnit(u)}
                      >
                        <Text style={trUnit === u ? commonStyles.pillTextActive : commonStyles.pillText}>{u}</Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                </>
              )}
              <Text style={commonStyles.label}>Transfer Miktarı ({trUnit || trProduct?.unit || 'Birim'})</Text>
              <TextInput style={commonStyles.input} keyboardType="decimal-pad" value={trQty} onChangeText={setTrQty} placeholder="Örn: 2" />
              {trProduct && Number(trQty) > 0 && (
                <Text style={{ color: COLORS.info, fontWeight: '700', fontSize: 12, marginBottom: 8 }}>
                  ➜ {trQty} {trUnit || trProduct.unit} = {toBaseQty(trQty, trUnit || trProduct.unit, trProduct)} {trProduct.unit}
                </Text>
              )}
              <Text style={commonStyles.label}>Açıklama</Text>
              <TextInput style={commonStyles.input} value={trDesc} onChangeText={setTrDesc} placeholder="Opsiyonel not..." />
              <TouchableOpacity style={commonStyles.amberBtn} onPress={submitTransfer} disabled={submitting}>
                <Text style={commonStyles.btnText}>{submitting ? 'Transfer Ediliyor...' : 'Transferi Kaydet'}</Text>
              </TouchableOpacity>
            </View>
          </ScrollView>
        </SafeAreaView>
      </Modal>

      {/* Stok Giriş / Sayım Düzeltme Modal */}
      <Modal visible={adjustOpen} animationType="slide" onRequestClose={() => setAdjustOpen(false)}>
        <SafeAreaView style={commonStyles.screen}>
          <View style={{ backgroundColor: COLORS.navy, padding: 14, flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ color: '#fff', fontWeight: '800', fontSize: 15 }}>± Mal Alımı / Sayım Düzeltmesi</Text>
            <TouchableOpacity onPress={() => setAdjustOpen(false)}>
              <Text style={{ color: '#fbbf24', fontWeight: '700' }}>✕ Kapat</Text>
            </TouchableOpacity>
          </View>
          <ScrollView contentContainerStyle={commonStyles.scroll}>
            <View style={commonStyles.card}>
              <PickerModal
                label="Ürün Seçin"
                placeholder="Ürün ara ve seç..."
                items={productOptions}
                selectedValue={adjProdId}
                selectedLabel={adjProduct ? `${adjProduct.code} — ${adjProduct.name}` : ''}
                onSelect={(val) => {
                  setAdjProdId(val);
                  const found = products.find((p) => p.id === val);
                  if (found) setAdjUnit(found.unit);
                }}
              />
              <PickerModal
                label="Depo"
                items={warehouseOptions}
                selectedValue={adjWh}
                selectedLabel={warehouses.find((w) => w.id === adjWh)?.name || ''}
                onSelect={setAdjWh}
                searchable={false}
              />
              <Text style={commonStyles.label}>İşlem Türü</Text>
              <View style={commonStyles.pillRow}>
                {[
                  ['purchase', 'Mal Alım (+)'],
                  ['adjustment_in', 'Sayım Fazlası (+)'],
                  ['adjustment_out', 'Sayım Eksiği (-)'],
                ].map(([k, lbl]) => (
                  <TouchableOpacity
                    key={k}
                    style={[commonStyles.pill, adjType === k && commonStyles.pillActive]}
                    onPress={() => setAdjType(k)}
                  >
                    <Text style={adjType === k ? commonStyles.pillTextActive : commonStyles.pillText}>{lbl}</Text>
                  </TouchableOpacity>
                ))}
              </View>
              {adjProduct && (
                <View style={commonStyles.pillRow}>
                  {[adjProduct.unit, adjProduct.sub_unit].filter(Boolean).map((u) => (
                    <TouchableOpacity
                      key={u}
                      style={[commonStyles.pill, adjUnit === u && commonStyles.pillActive]}
                      onPress={() => setAdjUnit(u)}
                    >
                      <Text style={adjUnit === u ? commonStyles.pillTextActive : commonStyles.pillText}>{u}</Text>
                    </TouchableOpacity>
                  ))}
                </View>
              )}
              <Text style={commonStyles.label}>Miktar ({adjUnit || adjProduct?.unit || 'Birim'})</Text>
              <TextInput style={commonStyles.input} keyboardType="decimal-pad" value={adjQty} onChangeText={setAdjQty} placeholder="Miktar" />
              {adjProduct && Number(adjQty) > 0 && (
                <Text style={{ color: COLORS.info, fontWeight: '700', fontSize: 12, marginBottom: 8 }}>
                  ➜ {adjQty} {adjUnit || adjProduct.unit} = {toBaseQty(adjQty, adjUnit || adjProduct.unit, adjProduct)} {adjProduct.unit}
                </Text>
              )}
              <TextInput style={commonStyles.input} value={adjDesc} onChangeText={setAdjDesc} placeholder="Açıklama (opsiyonel)" />
              <TouchableOpacity style={commonStyles.successBtn} onPress={submitAdjust} disabled={submitting}>
                <Text style={commonStyles.btnText}>{submitting ? 'Kaydediliyor...' : 'Stok Hareketini İşle'}</Text>
              </TouchableOpacity>
            </View>
          </ScrollView>
        </SafeAreaView>
      </Modal>

      {/* Ürün Stok Hareket Defteri Modal */}
      <Modal visible={Boolean(movModal)} animationType="slide" onRequestClose={() => setMovModal(null)}>
        <SafeAreaView style={commonStyles.screen}>
          <View style={{ backgroundColor: COLORS.navy, padding: 14, flexDirection: 'row', justifyContent: 'space-between' }}>
            <View style={{ flex: 1, marginRight: 8 }}>
              <Text style={{ color: '#fff', fontWeight: '800', fontSize: 14 }} numberOfLines={1}>
                {movModal?.product?.name}
              </Text>
              <Text style={{ color: '#fbbf24', fontSize: 11 }}>
                Stok Hareket Defteri • Toplam: {movModal?.current_total} {movModal?.product?.unit}
              </Text>
            </View>
            <TouchableOpacity onPress={() => setMovModal(null)}>
              <Text style={{ color: '#fff', fontWeight: '700' }}>✕ Kapat</Text>
            </TouchableOpacity>
          </View>
          <ScrollView contentContainerStyle={commonStyles.scroll}>
            <View style={commonStyles.card}>
              {movLoading ? (
                <ActivityIndicator color={COLORS.amber} style={{ marginVertical: 20 }} />
              ) : (movModal?.movements || []).length === 0 ? (
                <Text style={commonStyles.emptyText}>Hareket kaydı bulunamadı.</Text>
              ) : (
                movModal.movements.map((m) => (
                  <View key={m.id} style={commonStyles.row}>
                    <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                      <Text style={commonStyles.rowTitle}>
                        {m.warehouse_name} ({m.type})
                      </Text>
                      <Text
                        style={{
                          fontWeight: '800',
                          color: m.quantity >= 0 ? COLORS.success : COLORS.danger,
                        }}
                      >
                        {m.quantity >= 0 ? '+' : ''}
                        {m.quantity} {movModal.product.unit}
                      </Text>
                    </View>
                    <Text style={commonStyles.rowSub}>
                      {String(m.movement_date || '').slice(0, 16)} • Yürüyen: {m.running_balance} {movModal.product.unit} • {m.user_name}
                    </Text>
                    {m.notes ? <Text style={commonStyles.rowSub}>{m.notes}</Text> : null}
                  </View>
                ))
              )}
            </View>
          </ScrollView>
        </SafeAreaView>
      </Modal>
    </View>
  );
}
