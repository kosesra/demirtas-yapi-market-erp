import React, { useEffect, useState, useCallback, useRef } from 'react';
import {
  SafeAreaView,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  Alert,
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import AsyncStorage from '@react-native-async-storage/async-storage';
import NetInfo from '@react-native-community/netinfo';

import { COLORS } from './src/theme';
import NavBar from './src/components/NavBar';
import DashboardScreen from './src/screens/DashboardScreen';
import AccountsScreen from './src/screens/AccountsScreen';
import ProductsScreen from './src/screens/ProductsScreen';
import TradeScreen from './src/screens/TradeScreen';
import AgingScreen from './src/screens/AgingScreen';
import PatronAiScreen from './src/screens/PatronAiScreen';
import ReportsScreen from './src/screens/ReportsScreen';

const DEFAULT_API = 'https://demirtas-yapi-market-erp-production.up.railway.app';
const KEYS = {
  API_URL: 'vetra_api_url',
  TOKEN: 'vetra_token',
  USER: 'vetra_user',
  CACHE: 'vetra_bootstrap_cache_v2',
  QUEUE: 'vetra_offline_queue',
};

export default function App() {
  const [apiUrl, setApiUrl] = useState(DEFAULT_API);
  const [showServerInput, setShowServerInput] = useState(false);
  const [token, setToken] = useState(null);
  const [user, setUser] = useState(null);
  const [activeScreen, setActiveScreen] = useState('dashboard');

  const [isOnline, setIsOnline] = useState(true);
  const [reachabilityTick, setReachabilityTick] = useState(0);
  const [syncing, setSyncing] = useState(false);
  const [loading, setLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const syncInFlightRef = useRef(false);

  // Login inputs (temiz — sabit parola/e-posta yok)
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  // Önbellekli ERP verileri
  const [accounts, setAccounts] = useState([]);
  const [customers, setCustomers] = useState([]);
  const [products, setProducts] = useState([]);
  const [warehouses, setWarehouses] = useState([]);
  const [tcmbEur, setTcmbEur] = useState(null);
  const [queue, setQueue] = useState([]);

  // Ekran verileri
  const [dashboardData, setDashboardData] = useState(null);
  const [tradeData, setTradeData] = useState(null);
  const [agingData, setAgingData] = useState(null);
  const [importData, setImportData] = useState(null);
  const [patronData, setPatronData] = useState(null);
  const [auditData, setAuditData] = useState(null);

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
        setAccounts(parsed.accounts || parsed.customers || []);
        setCustomers(parsed.customers || []);
        setProducts(parsed.products || []);
        setWarehouses(parsed.warehouses || []);
        setTcmbEur(parsed.tcmb_eur || null);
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

  const apiFetch = useCallback(
    async (path, options = {}, overrideToken = null, overrideUrl = null) => {
      const activeToken = overrideToken || token;
      const activeUrl = (overrideUrl || apiUrl).replace(/\/$/, '');
      try {
        const res = await fetch(`${activeUrl}${path}`, {
          ...options,
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            ...(activeToken ? { Authorization: `Bearer ${activeToken}` } : {}),
            ...(options.headers || {}),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          const msg =
            data.message ||
            (data.errors ? Object.values(data.errors).flat()[0] : `Sunucu hatası (${res.status})`);
          const err = new Error(msg);
          err.status = res.status;
          throw err;
        }
        return data;
      } catch (e) {
        if (e.status) throw e;
        const netErr = new Error('Sunucuya ulaşılamadı. İnternet bağlantınızı kontrol edin.');
        netErr.isNetwork = true;
        throw netErr;
      }
    },
    [apiUrl, token]
  );

  const loadScreenData = useCallback(
    async (screen, activeToken = null, activeUrl = null, activeRole = null) => {
      const tk = activeToken || token;
      const rl = activeRole || user?.role;
      if (!tk) return;
      try {
        if (screen === 'dashboard') {
          const d = await apiFetch('/api/dashboard', {}, tk, activeUrl);
          setDashboardData(d);
        } else if (screen === 'trade') {
          const t = await apiFetch('/api/trade', {}, tk, activeUrl);
          setTradeData(t);
        } else if (screen === 'aging' && (rl === 'patron' || rl === 'muhasebe')) {
          const a = await apiFetch('/api/aging', {}, tk, activeUrl);
          setAgingData(a);
        } else if (screen === 'import_report' && (rl === 'patron' || rl === 'muhasebe')) {
          const ir = await apiFetch('/api/import-report', {}, tk, activeUrl);
          setImportData(ir);
        } else if (screen === 'patron' && rl === 'patron') {
          const p = await apiFetch('/api/patron', {}, tk, activeUrl);
          setPatronData(p);
        } else if (screen === 'audit' && rl === 'patron') {
          const au = await apiFetch('/api/audit-logs', {}, tk, activeUrl);
          setAuditData(au);
        }
      } catch {
        // Offline modda önbellek korunur
      }
    },
    [apiFetch, token, user]
  );

  const fetchBootstrap = useCallback(
    async (activeToken = null, activeUrl = null) => {
      const tk = activeToken || token;
      if (!tk) return;
      try {
        const data = await apiFetch('/api/bootstrap', {}, tk, activeUrl);
        setAccounts(data.accounts || data.customers || []);
        setCustomers(data.customers || []);
        setProducts(data.products || []);
        setWarehouses(data.warehouses || []);
        setTcmbEur(data.tcmb_eur || null);
        await AsyncStorage.setItem(KEYS.CACHE, JSON.stringify(data));
      } catch {
        // Offline modda cihaz önbelleği kullanılır
      }
    },
    [apiFetch, token]
  );

  const syncQueue = useCallback(
    async (activeToken, activeUrl) => {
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
    },
    []
  );

  const refreshAll = useCallback(async () => {
    if (!token) return;
    setRefreshing(true);
    try {
      await syncQueue(token, apiUrl);
      await fetchBootstrap(token, apiUrl);
      await loadScreenData(activeScreen, token, apiUrl, user?.role);
    } finally {
      setRefreshing(false);
    }
  }, [token, apiUrl, activeScreen, user, syncQueue, fetchBootstrap, loadScreenData]);

  // Çevrimiçi olunca 600ms bekleyip kuyruk + katalog + aktif ekranı yenile
  useEffect(() => {
    if (!isOnline || !token) return;
    let cancelled = false;
    const timer = setTimeout(async () => {
      if (cancelled) return;
      await syncQueue(token, apiUrl);
      if (!cancelled) {
        await fetchBootstrap(token, apiUrl);
        await loadScreenData(activeScreen, token, apiUrl, user?.role);
      }
    }, 600);
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [isOnline, reachabilityTick, token, apiUrl, activeScreen, user, syncQueue, fetchBootstrap, loadScreenData]);

  // Android uçak modu kapatıldıktan sonra DNS 2-5 sn geç gelirse 5 sn'de bir otomatik dene
  useEffect(() => {
    if (!isOnline || !token || queue.length === 0) return;
    const interval = setInterval(async () => {
      const synced = await syncQueue(token, apiUrl);
      if (synced > 0) {
        await fetchBootstrap(token, apiUrl);
        await loadScreenData(activeScreen, token, apiUrl, user?.role);
      }
    }, 5000);
    return () => clearInterval(interval);
  }, [isOnline, token, queue.length, apiUrl, activeScreen, user, syncQueue, fetchBootstrap, loadScreenData]);

  async function handleLogin() {
    if (!email.trim() || !password) {
      return Alert.alert('Uyarı', 'Lütfen e-posta ve parolanızı girin.');
    }
    setLoading(true);
    try {
      const cleanUrl = apiUrl.replace(/\/$/, '');
      const data = await apiFetch(
        '/api/auth/login',
        {
          method: 'POST',
          body: JSON.stringify({ email: email.trim(), password, device_name: 'expo-android' }),
        },
        null,
        cleanUrl
      );
      await AsyncStorage.setItem(KEYS.API_URL, cleanUrl);
      await AsyncStorage.setItem(KEYS.TOKEN, data.token);
      await AsyncStorage.setItem(KEYS.USER, JSON.stringify(data.user));
      setToken(data.token);
      setUser(data.user);
      setActiveScreen('dashboard');
      setPassword('');
      await fetchBootstrap(data.token, cleanUrl);
      await loadScreenData('dashboard', data.token, cleanUrl, data.user?.role);
    } catch (e) {
      Alert.alert('Giriş Başarısız', e.message || 'Bilgilerinizi kontrol edin.');
    } finally {
      setLoading(false);
    }
  }

  async function handleLogout() {
    try {
      if (isOnline && token) {
        await apiFetch('/api/auth/logout', { method: 'POST' });
      }
    } catch {}
    await AsyncStorage.multiRemove([KEYS.TOKEN, KEYS.USER]);
    setToken(null);
    setUser(null);
    setActiveScreen('dashboard');
  }

  async function handleEnqueueOrder(payload) {
    const nextQueue = [...queue, payload];
    await AsyncStorage.setItem(KEYS.QUEUE, JSON.stringify(nextQueue));
    setQueue(nextQueue);
  }

  function handleNavigate(screenKey) {
    setActiveScreen(screenKey);
    if (isOnline && token) {
      loadScreenData(screenKey, token, apiUrl, user?.role);
    }
  }

  if (!token) {
    return (
      <SafeAreaView style={styles.loginContainer}>
        <StatusBar style="light" />
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ width: '100%' }}>
          <View style={styles.loginCard}>
            <View style={styles.loginLogoRow}>
              <View style={styles.logoMark}>
                <Text style={styles.logoMarkText}>V</Text>
              </View>
              <View>
                <Text style={styles.loginBrand}>VETRA ERP</Text>
                <Text style={styles.loginSub}>SAHA &amp; DEPO İŞLETİM SİSTEMİ</Text>
              </View>
            </View>

            <Text style={styles.label}>E-posta Adresi</Text>
            <TextInput
              style={styles.input}
              value={email}
              onChangeText={setEmail}
              placeholder="ornek@firma.com"
              placeholderTextColor={COLORS.muted}
              autoCapitalize="none"
              keyboardType="email-address"
            />

            <Text style={styles.label}>Parola</Text>
            <TextInput
              style={styles.input}
              value={password}
              onChangeText={setPassword}
              placeholder="••••••••"
              placeholderTextColor={COLORS.muted}
              secureTextEntry
            />

            <TouchableOpacity style={styles.loginBtn} onPress={handleLogin} disabled={loading}>
              {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.loginBtnText}>Giriş Yap</Text>}
            </TouchableOpacity>

            <TouchableOpacity
              style={{ marginTop: 14, alignItems: 'center' }}
              onPress={() => setShowServerInput((s) => !s)}
            >
              <Text style={{ color: COLORS.muted, fontSize: 11.5 }}>
                {showServerInput ? '▲ Sunucu ayarını gizle' : '⚙ Sunucu Adresi Ayarı'}
              </Text>
            </TouchableOpacity>

            {showServerInput && (
              <View style={{ marginTop: 8 }}>
                <TextInput
                  style={styles.input}
                  value={apiUrl}
                  onChangeText={setApiUrl}
                  autoCapitalize="none"
                  placeholder="https://..."
                />
              </View>
            )}
          </View>
        </KeyboardAvoidingView>
      </SafeAreaView>
    );
  }

  return (
    <View style={{ flex: 1, backgroundColor: COLORS.bg }}>
      <StatusBar style="light" />
      <NavBar
        user={user}
        activeScreen={activeScreen}
        onNavigate={handleNavigate}
        isOnline={isOnline}
        syncing={syncing}
        queueCount={queue.length}
        onRefresh={refreshAll}
        onLogout={handleLogout}
      />

      <View style={{ flex: 1 }}>
        {activeScreen === 'dashboard' && (
          <DashboardScreen
            user={user}
            dashboard={dashboardData}
            tcmbEur={tcmbEur}
            customers={customers}
            products={products}
            queueCount={queue.length}
            refreshing={refreshing}
            onRefresh={refreshAll}
            onNavigate={handleNavigate}
          />
        )}

        {activeScreen === 'accounts' && (
          <AccountsScreen
            accounts={accounts}
            user={user}
            apiFetch={apiFetch}
            isOnline={isOnline}
            onRefresh={refreshAll}
          />
        )}

        {activeScreen === 'products' && (
          <ProductsScreen
            products={products}
            warehouses={warehouses}
            user={user}
            apiFetch={apiFetch}
            isOnline={isOnline}
            onRefresh={refreshAll}
          />
        )}

        {activeScreen === 'trade' && (
          <TradeScreen
            user={user}
            customers={customers}
            products={products}
            warehouses={warehouses}
            tradeData={tradeData}
            queue={queue}
            isOnline={isOnline}
            syncing={syncing}
            refreshing={refreshing}
            apiFetch={apiFetch}
            onEnqueueOrder={handleEnqueueOrder}
            onSyncNow={refreshAll}
            onRefresh={refreshAll}
          />
        )}

        {activeScreen === 'aging' && (
          <AgingScreen agingData={agingData} refreshing={refreshing} onRefresh={refreshAll} />
        )}

        {activeScreen === 'patron' && (
          <PatronAiScreen
            patronData={patronData}
            apiFetch={apiFetch}
            isOnline={isOnline}
            refreshing={refreshing}
            onRefresh={refreshAll}
          />
        )}

        {(activeScreen === 'import_report' || activeScreen === 'audit') && (
          <ReportsScreen
            mode={activeScreen}
            importData={importData}
            auditData={auditData}
            refreshing={refreshing}
            onRefresh={refreshAll}
          />
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  loginContainer: {
    flex: 1,
    backgroundColor: '#1e293b',
    justifyContent: 'center',
    padding: 20,
  },
  loginCard: {
    backgroundColor: '#fff',
    borderRadius: 14,
    padding: 22,
    shadowColor: '#000',
    shadowOpacity: 0.25,
    shadowRadius: 12,
    elevation: 6,
  },
  loginLogoRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 12,
    marginBottom: 22,
  },
  logoMark: {
    width: 44,
    height: 44,
    borderRadius: 11,
    backgroundColor: COLORS.navy,
    borderWidth: 2,
    borderColor: COLORS.amberBright,
    alignItems: 'center',
    justifyContent: 'center',
  },
  logoMarkText: { color: COLORS.amberBright, fontSize: 24, fontWeight: '900' },
  loginBrand: { fontSize: 22, fontWeight: '900', color: COLORS.navy, letterSpacing: 0.5 },
  loginSub: { fontSize: 10, fontWeight: '700', color: COLORS.muted, letterSpacing: 1 },
  label: { fontSize: 12.5, fontWeight: '600', color: '#334155', marginBottom: 5, marginTop: 6 },
  input: {
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: 8,
    paddingHorizontal: 12,
    paddingVertical: 11,
    fontSize: 14,
    color: COLORS.text,
    marginBottom: 10,
    backgroundColor: '#fff',
  },
  loginBtn: {
    backgroundColor: '#2563eb',
    paddingVertical: 13,
    borderRadius: 8,
    alignItems: 'center',
    marginTop: 6,
  },
  loginBtnText: { color: '#fff', fontWeight: '700', fontSize: 15 },
});
