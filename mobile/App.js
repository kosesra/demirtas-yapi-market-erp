import React, { useEffect, useState, useMemo, useCallback, useRef } from 'react';
import {
  SafeAreaView,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  StyleSheet,
  Alert,
  ActivityIndicator,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import AsyncStorage from '@react-native-async-storage/async-storage';
import NetInfo from '@react-native-community/netinfo';
import {
  toBaseQty,
  toSecondaryQty,
  calculateOrderTotals,
  generateUuid,
  formatMoney,
} from './src/units';

const DEFAULT_API = 'https://demirtas-yapi-market-erp-production.up.railway.app';
const KEYS = {
  API_URL: 'vetra_api_url',
  TOKEN: 'vetra_token',
  USER: 'vetra_user',
  CACHE: 'vetra_bootstrap_cache',
  QUEUE: 'vetra_offline_queue',
};

export default function App() {
  const [apiUrl, setApiUrl] = useState(DEFAULT_API);
  const [token, setToken] = useState(null);
  const [user, setUser] = useState(null);
  const [isOnline, setIsOnline] = useState(true);
  const [reachabilityTick, setReachabilityTick] = useState(0);
  const [syncing, setSyncing] = useState(false);
  const [loading, setLoading] = useState(false);
  const syncInFlightRef = useRef(false);

  // Login state
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  // Offline-cached ERP catalog
  const [customers, setCustomers] = useState([]);
  const [products, setProducts] = useState([]);
  const [warehouses, setWarehouses] = useState([]);
  const [recentOrders, setRecentOrders] = useState([]);
  const [queue, setQueue] = useState([]);
  const [syncedAt, setSyncedAt] = useState(null);

  // Order builder state
  const [customerSearch, setCustomerSearch] = useState('');
  const [selectedCustomer, setSelectedCustomer] = useState(null);
  const [selectedWarehouseId, setSelectedWarehouseId] = useState(null);
  const [productSearch, setProductSearch] = useState('');
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [qtyInput, setQtyInput] = useState('');
  const [selectedUnit, setSelectedUnit] = useState('');
  const [lineDiscountInput, setLineDiscountInput] = useState('0');
  const [generalDiscount, setGeneralDiscount] = useState('0');
  const [cart, setCart] = useState([]);

  useEffect(() => {
    (async () => {
      const [savedUrl, savedToken, savedUser, savedCache, savedQueue] = await Promise.all([
        AsyncStorage.getItem(KEYS.API_URL),
        AsyncStorage.getItem(KEYS.TOKEN),
        AsyncStorage.getItem(KEYS.USER),
        AsyncStorage.getItem(KEYS.CACHE),
        AsyncStorage.getItem(KEYS.QUEUE),
      ]);
      if (savedUrl) setApiUrl(savedUrl);
      if (savedToken) setToken(savedToken);
      if (savedUser) setUser(JSON.parse(savedUser));
      if (savedCache) {
        const parsed = JSON.parse(savedCache);
        setCustomers(parsed.customers || []);
        setProducts(parsed.products || []);
        setWarehouses(parsed.warehouses || []);
        setRecentOrders(parsed.recent_orders || []);
        setSyncedAt(parsed.synced_at || null);
        if (parsed.warehouses?.length) setSelectedWarehouseId(parsed.warehouses[0].id);
      }
      if (savedQueue) setQueue(JSON.parse(savedQueue));
    })();

    const unsub = NetInfo.addEventListener((state) => {
      const online = Boolean(state.isConnected && state.isInternetReachable !== false);
      setIsOnline(online);
      if (online && state.isInternetReachable === true) {
        setReachabilityTick((t) => t + 1);
      }
    });
    return () => unsub();
  }, []);

  const syncQueue = useCallback(async (activeToken, activeUrl) => {
    if (syncInFlightRef.current || !activeToken) return 0;
    const raw = await AsyncStorage.getItem(KEYS.QUEUE);
    const items = raw ? JSON.parse(raw) : [];
    if (!items.length) return 0;

    syncInFlightRef.current = true;
    setSyncing(true);

    const remaining = [];
    let syncedCount = 0;
    const rejectedMessages = [];

    try {
      for (const order of items) {
        try {
          const res = await fetch(`${activeUrl.replace(/\/$/, '')}/api/orders`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
              Authorization: `Bearer ${activeToken}`,
            },
            body: JSON.stringify(order),
          });
          if (res.ok) {
            syncedCount++;
          } else if (res.status === 422) {
            let msg = 'Doğrulama hatası';
            try {
              const errData = await res.json();
              msg = errData.message || msg;
            } catch {}
            rejectedMessages.push(msg);
          } else {
            remaining.push(order);
          }
        } catch {
          remaining.push(order);
        }
      }

      await AsyncStorage.setItem(KEYS.QUEUE, JSON.stringify(remaining));
      setQueue(remaining);

      if (syncedCount > 0 && rejectedMessages.length > 0) {
        Alert.alert(
          'Senkronizasyon Özeti',
          `${syncedCount} sipariş sunucuya iletildi, ${rejectedMessages.length} sipariş reddedildi:\n• ${rejectedMessages.join('\n• ')}`
        );
      } else if (syncedCount > 0) {
        Alert.alert('Senkronizasyon Tamamlandı', `${syncedCount} çevrimdışı sipariş sunucuya iletildi.`);
      } else if (rejectedMessages.length > 0) {
        Alert.alert('Sipariş Reddedildi', rejectedMessages.join('\n'));
      }
    } finally {
      syncInFlightRef.current = false;
      setSyncing(false);
    }

    return syncedCount;
  }, []);

  const fetchBootstrap = useCallback(async (activeToken, activeUrl) => {
    if (!activeToken) return;
    setLoading(true);
    try {
      const res = await fetch(`${activeUrl.replace(/\/$/, '')}/api/bootstrap`, {
        headers: { Accept: 'application/json', Authorization: `Bearer ${activeToken}` },
      });
      if (!res.ok) throw new Error('Veriler güncellenemedi.');
      const data = await res.json();
      setCustomers(data.customers || []);
      setProducts(data.products || []);
      setWarehouses(data.warehouses || []);
      setSyncedAt(data.synced_at);
      if (data.warehouses?.length) {
        setSelectedWarehouseId((prev) => prev || data.warehouses[0].id);
      }
      let latestOrders = [];
      try {
        const oRes = await fetch(`${activeUrl.replace(/\/$/, '')}/api/orders`, {
          headers: { Accept: 'application/json', Authorization: `Bearer ${activeToken}` },
        });
        if (oRes.ok) {
          const oData = await oRes.json();
          latestOrders = (oData.orders || []).slice(0, 10);
          setRecentOrders(latestOrders);
        }
      } catch {}
      await AsyncStorage.setItem(KEYS.CACHE, JSON.stringify({ ...data, recent_orders: latestOrders }));
    } catch {
      // Offline modda önbellekteki veriler kullanılmaya devam eder
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (!isOnline || !token) return;
    let cancelled = false;
    const timer = setTimeout(async () => {
      if (cancelled) return;
      await syncQueue(token, apiUrl);
      if (!cancelled) {
        await fetchBootstrap(token, apiUrl);
      }
    }, 600);
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [isOnline, reachabilityTick, token, apiUrl, syncQueue, fetchBootstrap]);

  // Android'de uçak modu kapatıldıktan sonra DNS 2-5 sn geç gelebilir; kuyruk boşalana kadar otomatik dene
  useEffect(() => {
    if (!isOnline || !token || queue.length === 0) return;
    const interval = setInterval(async () => {
      const synced = await syncQueue(token, apiUrl);
      if (synced > 0) {
        await fetchBootstrap(token, apiUrl);
      }
    }, 5000);
    return () => clearInterval(interval);
  }, [isOnline, token, queue.length, apiUrl, syncQueue, fetchBootstrap]);

  async function handleLogin() {
    setLoading(true);
    try {
      const cleanUrl = apiUrl.replace(/\/$/, '');
      const res = await fetch(`${cleanUrl}/api/auth/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email, password, device_name: 'expo-android' }),
      });
      const data = await res.json();
      if (!res.ok) {
        Alert.alert('Giriş Başarısız', data.message || 'Bilgilerinizi kontrol edin.');
        return;
      }
      await AsyncStorage.setItem(KEYS.API_URL, cleanUrl);
      await AsyncStorage.setItem(KEYS.TOKEN, data.token);
      await AsyncStorage.setItem(KEYS.USER, JSON.stringify(data.user));
      setToken(data.token);
      setUser(data.user);
      await fetchBootstrap(data.token, cleanUrl);
    } catch {
      Alert.alert('Bağlantı Hatası', 'Sunucuya erişilemedi. URL adresini kontrol edin.');
    } finally {
      setLoading(false);
    }
  }

  async function handleLogout() {
    await AsyncStorage.multiRemove([KEYS.TOKEN, KEYS.USER]);
    setToken(null);
    setUser(null);
  }

  function addProductToCart() {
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
        discount_rate: parseFloat(lineDiscountInput || '0') || 0,
      },
    ]);
    setQtyInput('');
    setLineDiscountInput('0');
  }

  const totals = useMemo(() => calculateOrderTotals(cart, generalDiscount), [cart, generalDiscount]);

  async function submitOrder() {
    if (!selectedCustomer) return Alert.alert('Uyarı', 'Lütfen müşteri seçin.');
    if (selectedCustomer.is_blocked) {
      return Alert.alert('Bloke Cari', `Bu cari bloke edilmiştir (${selectedCustomer.notes || 'Konkordato/Kapalı'}). Sipariş açılamaz!`);
    }
    if (!selectedWarehouseId) return Alert.alert('Uyarı', 'Depo seçin.');
    if (!cart.length) return Alert.alert('Uyarı', 'En az bir ürün kalemi ekleyin.');

    const payload = {
      client_uuid: generateUuid(),
      account_id: selectedCustomer.id,
      warehouse_id: selectedWarehouseId,
      general_discount_rate: parseFloat(generalDiscount || '0') || 0,
      items: cart.map((c) => ({
        product_id: c.product.id,
        quantity: c.quantity,
        unit: c.unit,
        discount_rate: c.discount_rate,
      })),
    };

    if (!isOnline) {
      const nextQueue = [...queue, payload];
      await AsyncStorage.setItem(KEYS.QUEUE, JSON.stringify(nextQueue));
      setQueue(nextQueue);
      setCart([]);
      Alert.alert('Çevrimdışı Kaydedildi', 'İnternet yok! Sipariş cihaz hafızasına kaydedildi, bağlantı gelince otomatik gönderilecek.');
      return;
    }

    setLoading(true);
    try {
      const res = await fetch(`${apiUrl.replace(/\/$/, '')}/api/orders`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!res.ok) {
        Alert.alert('Sipariş Hatası', data.message || 'Sipariş kaydedilemedi.');
        return;
      }
      setCart([]);
      Alert.alert('Başarılı', data.message || `Sipariş oluşturuldu (${data.order_no}).`);
      fetchBootstrap(token, apiUrl);
    } catch {
      const nextQueue = [...queue, payload];
      await AsyncStorage.setItem(KEYS.QUEUE, JSON.stringify(nextQueue));
      setQueue(nextQueue);
      setCart([]);
      Alert.alert('Kuyruğa Alındı', 'Sunucuya ulaşılamadı, sipariş çevrimdışı kuyruğa alındı.');
    } finally {
      setLoading(false);
    }
  }

  const filteredCustomers = useMemo(() => {
    const q = customerSearch.trim().toLowerCase();
    if (!q) return customers.slice(0, 8);
    return customers.filter((c) => c.name.toLowerCase().includes(q) || c.code.toLowerCase().includes(q)).slice(0, 10);
  }, [customers, customerSearch]);

  const filteredProducts = useMemo(() => {
    const q = productSearch.trim().toLowerCase();
    if (!q) return products.slice(0, 8);
    return products.filter((p) => p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q)).slice(0, 10);
  }, [products, productSearch]);

  if (!token) {
    return (
      <SafeAreaView style={styles.container}>
        <View style={styles.loginBox}>
          <Text style={styles.brand}>VETRA ERP</Text>
          <Text style={styles.subtitle}>Demirtaş Yapı Market — Saha Satış (Expo)</Text>
          <Text style={styles.label}>Sunucu Adresi</Text>
          <TextInput style={styles.input} value={apiUrl} onChangeText={setApiUrl} autoCapitalize="none" />
          <Text style={styles.label}>E-Posta</Text>
          <TextInput style={styles.input} value={email} onChangeText={setEmail} placeholder="ornek@firma.com" autoCapitalize="none" keyboardType="email-address" />
          <Text style={styles.label}>Parola</Text>
          <TextInput style={styles.input} value={password} onChangeText={setPassword} placeholder="Parolanız" secureTextEntry />
          <TouchableOpacity style={styles.primaryBtn} onPress={handleLogin} disabled={loading}>
            {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.btnText}>Giriş Yap</Text>}
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  const projectedBalance = selectedCustomer ? selectedCustomer.current_balance + totals.grand_total : 0;
  const exceedsRisk =
    selectedCustomer &&
    !selectedCustomer.is_unlimited_risk &&
    selectedCustomer.risk_limit !== null &&
    projectedBalance > selectedCustomer.risk_limit;

  return (
    <SafeAreaView style={styles.container}>
      <View style={[styles.banner, isOnline ? styles.bannerOnline : styles.bannerOffline]}>
        <Text style={styles.bannerText}>
          {syncing ? '🔄 Gönderiliyor...' : isOnline ? '🟢 Çevrimiçi' : '🟠 Çevrimdışı Mod'} • {user?.name} • Kuyruk: {queue.length}
        </Text>
        <TouchableOpacity onPress={handleLogout}>
          <Text style={styles.logoutLink}>Çıkış</Text>
        </TouchableOpacity>
      </View>

      <ScrollView contentContainerStyle={styles.scroll}>
        {/* 1. Müşteri Seçimi + Bakiye & Risk Durumu */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>1. Müşteri Seçimi (Bakiye & Risk Durumu)</Text>
          <TextInput
            style={styles.input}
            placeholder="Müşteri adı veya kodu ara..."
            value={customerSearch}
            onChangeText={setCustomerSearch}
          />
          {filteredCustomers.map((c) => (
            <TouchableOpacity
              key={c.id}
              style={[styles.listRow, selectedCustomer?.id === c.id && styles.listRowActive]}
              onPress={() => setSelectedCustomer(c)}
            >
              <Text style={styles.rowTitle}>
                {c.code} - {c.name} {c.is_blocked ? '⛔ [BLOKE]' : ''}
              </Text>
              <Text style={styles.rowSub}>
                Bakiye: {formatMoney(c.current_balance)} {c.currency} | Limit:{' '}
                {c.is_unlimited_risk ? 'Limitsiz' : c.risk_limit !== null ? `${formatMoney(c.risk_limit)} ${c.currency}` : '-'}
              </Text>
            </TouchableOpacity>
          ))}

          {selectedCustomer && (
            <View style={[styles.riskBox, selectedCustomer.is_blocked ? styles.riskDanger : exceedsRisk ? styles.riskWarn : styles.riskOk]}>
              <Text style={styles.riskText}>
                {selectedCustomer.is_blocked
                  ? `⛔ BLOKE CARİ: ${selectedCustomer.notes || 'Sipariş açılamaz!'}`
                  : exceedsRisk
                  ? `⚠️ RİSK LİMİTİ AŞIMI! Sipariş sonrası: ₺${formatMoney(projectedBalance)} (Limit: ₺${formatMoney(selectedCustomer.risk_limit)}). Patron onayına düşecek.`
                  : `✅ Uygun — Bakiye: ₺${formatMoney(selectedCustomer.current_balance)} | Sipariş Sonrası: ₺${formatMoney(projectedBalance)}`}
              </Text>
            </View>
          )}
        </View>

        {/* 2. Depo & Ürün Seçimi (Açık Birim Seçicili) */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>2. Depo & Ürün Ekle (Birim Dönüşümlü)</Text>
          <View style={styles.pillRow}>
            {warehouses.map((w) => (
              <TouchableOpacity
                key={w.id}
                style={[styles.pill, selectedWarehouseId === w.id && styles.pillActive]}
                onPress={() => setSelectedWarehouseId(w.id)}
              >
                <Text style={selectedWarehouseId === w.id ? styles.pillTextActive : styles.pillText}>{w.name}</Text>
              </TouchableOpacity>
            ))}
          </View>

          <TextInput
            style={styles.input}
            placeholder="Ürün adı veya stok kodu ara..."
            value={productSearch}
            onChangeText={setProductSearch}
          />
          {filteredProducts.map((p) => {
            const whStock = Number(p.warehouse_stocks?.[String(selectedWarehouseId)] || 0);
            const secStock = toSecondaryQty(whStock, p);
            return (
              <TouchableOpacity
                key={p.id}
                style={[styles.listRow, selectedProduct?.id === p.id && styles.listRowActive]}
                onPress={() => {
                  setSelectedProduct(p);
                  setSelectedUnit(p.unit);
                }}
              >
                <Text style={styles.rowTitle}>
                  {p.code} - {p.name}
                </Text>
                <Text style={styles.rowSub}>
                  ₺{formatMoney(p.sale_price)}/{p.unit} (%{p.vat_rate} KDV) | Stok: {whStock} {p.unit}
                  {secStock !== null ? ` (${secStock} ${p.sub_unit})` : ''}
                </Text>
              </TouchableOpacity>
            );
          })}

          {selectedProduct && (
            <View style={styles.unitBox}>
              <Text style={styles.label}>
                Birim Seçin ({selectedProduct.unit_relation || `Ana Birim: ${selectedProduct.unit}`})
              </Text>
              <View style={styles.pillRow}>
                {[selectedProduct.unit, selectedProduct.sub_unit].filter(Boolean).map((u) => (
                  <TouchableOpacity
                    key={u}
                    style={[styles.pill, selectedUnit === u && styles.pillActive]}
                    onPress={() => setSelectedUnit(u)}
                  >
                    <Text style={selectedUnit === u ? styles.pillTextActive : styles.pillText}>{u}</Text>
                  </TouchableOpacity>
                ))}
              </View>
              <View style={styles.inlineRow}>
                <TextInput
                  style={[styles.input, { flex: 1, marginRight: 8 }]}
                  placeholder={`Miktar (${selectedUnit})`}
                  keyboardType="decimal-pad"
                  value={qtyInput}
                  onChangeText={setQtyInput}
                />
                <TextInput
                  style={[styles.input, { width: 90 }]}
                  placeholder="İsk. %"
                  keyboardType="decimal-pad"
                  value={lineDiscountInput}
                  onChangeText={setLineDiscountInput}
                />
              </View>
              {Number(qtyInput) > 0 && (
                <Text style={styles.conversionPreview}>
                  ➜ {qtyInput} {selectedUnit} = {toBaseQty(qtyInput, selectedUnit, selectedProduct)} {selectedProduct.unit}
                </Text>
              )}
              <TouchableOpacity style={styles.secondaryBtn} onPress={addProductToCart}>
                <Text style={styles.btnText}>+ Sepete Ekle</Text>
              </TouchableOpacity>
            </View>
          )}
        </View>

        {/* 3. Sepet & Sipariş Gönder */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>3. Sipariş Özeti ({cart.length} Kalem)</Text>
          {cart.map((c) => {
            const baseQty = toBaseQty(c.quantity, c.unit, c.product);
            return (
              <View key={c.key} style={styles.cartRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.rowTitle}>{c.product.name}</Text>
                  <Text style={styles.rowSub}>
                    {c.quantity} {c.unit} ({baseQty} {c.product.unit}) • İsk: %{c.discount_rate} • KDV: %{c.product.vat_rate}
                  </Text>
                </View>
                <TouchableOpacity onPress={() => setCart((prev) => prev.filter((x) => x.key !== c.key))}>
                  <Text style={{ color: '#dc2626', fontWeight: '700' }}>Sil</Text>
                </TouchableOpacity>
              </View>
            );
          })}

          <Text style={styles.label}>Genel İskonto (%)</Text>
          <TextInput style={styles.input} value={generalDiscount} onChangeText={setGeneralDiscount} keyboardType="decimal-pad" />

          <Text style={styles.totalLine}>Ara Toplam: ₺{formatMoney(totals.subtotal)} | İskonto: ₺{formatMoney(totals.discount_total)}</Text>
          <Text style={styles.totalLine}>KDV: ₺{formatMoney(totals.vat_total)}</Text>
          <Text style={styles.grandTotal}>GENEL TOPLAM: ₺{formatMoney(totals.grand_total)}</Text>

          <TouchableOpacity style={styles.primaryBtn} onPress={submitOrder} disabled={loading}>
            <Text style={styles.btnText}>{isOnline ? 'Siparişi Gönder' : 'Çevrimdışı Kaydet'}</Text>
          </TouchableOpacity>

          {queue.length > 0 && isOnline && (
            <TouchableOpacity
              style={[styles.secondaryBtn, { marginTop: 8 }]}
              disabled={syncing}
              onPress={async () => {
                const synced = await syncQueue(token, apiUrl);
                if (synced > 0) await fetchBootstrap(token, apiUrl);
              }}
            >
              <Text style={styles.btnText}>
                {syncing ? 'Gönderiliyor...' : `Bekleyen ${queue.length} Siparişi Şimdi Gönder`}
              </Text>
            </TouchableOpacity>
          )}
          {syncedAt && <Text style={styles.syncMeta}>Son katalog eşitleme: {syncedAt}</Text>}
        </View>

        {/* 4. Bekleyen Çevrimdışı Kuyruk & Son Siparişler */}
        {(queue.length > 0 || recentOrders.length > 0) && (
          <View style={styles.card}>
            <Text style={styles.cardTitle}>4. Sipariş Durumu &amp; Çevrimdışı Kuyruk</Text>
            {queue.map((qItem) => (
              <View key={qItem.client_uuid} style={[styles.listRow, { backgroundColor: '#fef3c7', borderRadius: 6, marginBottom: 4 }]}>
                <Text style={styles.rowTitle}>🟠 Çevrimdışı Kuyrukta ({qItem.items.length} kalem)</Text>
                <Text style={styles.rowSub}>UUID: {qItem.client_uuid.slice(0, 8)}... — İnternet gelince otomatik gönderilecek</Text>
              </View>
            ))}
            {recentOrders.slice(0, 6).map((ord) => (
              <View key={ord.id} style={styles.listRow}>
                <Text style={styles.rowTitle}>
                  {ord.order_no} — {ord.account_name}
                </Text>
                <Text style={styles.rowSub}>
                  ₺{formatMoney(ord.grand_total)} • {ord.warehouse_name} • Durum: {ord.status}
                </Text>
              </View>
            ))}
          </View>
        )}
      </ScrollView>
      <StatusBar style="light" />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#f1f5f9' },
  loginBox: { margin: 20, marginTop: 60, backgroundColor: '#fff', padding: 20, borderRadius: 12 },
  brand: { fontSize: 26, fontWeight: '800', color: '#0f172a', textAlign: 'center' },
  subtitle: { fontSize: 13, color: '#64748b', textAlign: 'center', marginBottom: 20 },
  banner: { padding: 12, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  bannerOnline: { backgroundColor: '#0f172a' },
  bannerOffline: { backgroundColor: '#b45309' },
  bannerText: { color: '#fff', fontWeight: '600', fontSize: 12 },
  logoutLink: { color: '#fbbf24', fontWeight: '700', fontSize: 12 },
  scroll: { padding: 12, paddingBottom: 40 },
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 14, marginBottom: 12 },
  cardTitle: { fontSize: 15, fontWeight: '700', color: '#0f172a', marginBottom: 8 },
  label: { fontSize: 12, fontWeight: '600', color: '#334155', marginTop: 6, marginBottom: 4 },
  input: { borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 8, padding: 10, backgroundColor: '#fff', marginBottom: 8 },
  listRow: { padding: 8, borderBottomWidth: 1, borderBottomColor: '#e2e8f0' },
  listRowActive: { backgroundColor: '#fef3c7', borderRadius: 6 },
  rowTitle: { fontSize: 13, fontWeight: '600', color: '#0f172a' },
  rowSub: { fontSize: 11, color: '#475569' },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 8 },
  pill: { paddingHorizontal: 12, paddingVertical: 6, borderRadius: 20, backgroundColor: '#e2e8f0' },
  pillActive: { backgroundColor: '#d97706' },
  pillText: { color: '#1e293b', fontWeight: '600', fontSize: 12 },
  pillTextActive: { color: '#fff', fontWeight: '700', fontSize: 12 },
  unitBox: { marginTop: 8, padding: 10, backgroundColor: '#f8fafc', borderRadius: 8, borderWidth: 1, borderColor: '#cbd5e1' },
  inlineRow: { flexDirection: 'row', alignItems: 'center' },
  conversionPreview: { fontSize: 12, fontWeight: '700', color: '#0369a1', marginBottom: 8 },
  riskBox: { marginTop: 8, padding: 10, borderRadius: 8 },
  riskDanger: { backgroundColor: '#fee2e2' },
  riskWarn: { backgroundColor: '#fef3c7' },
  riskOk: { backgroundColor: '#dcfce7' },
  riskText: { fontSize: 12, fontWeight: '600', color: '#0f172a' },
  cartRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: '#e2e8f0' },
  totalLine: { fontSize: 13, color: '#334155', marginTop: 2 },
  grandTotal: { fontSize: 17, fontWeight: '800', color: '#0f172a', marginVertical: 8 },
  primaryBtn: { backgroundColor: '#0f172a', padding: 13, borderRadius: 8, alignItems: 'center' },
  secondaryBtn: { backgroundColor: '#d97706', padding: 11, borderRadius: 8, alignItems: 'center' },
  btnText: { color: '#fff', fontWeight: '700', fontSize: 14 },
  syncMeta: { fontSize: 11, color: '#64748b', marginTop: 8, textAlign: 'center' },
});
