import React from 'react';
import { ScrollView, View, Text, TouchableOpacity, RefreshControl } from 'react-native';
import { COLORS, commonStyles, statusMeta } from '../theme';
import { formatMoney } from '../units';
import { getMenuForRole } from '../components/NavBar';

export default function DashboardScreen({
  user,
  dashboard,
  tcmbEur,
  customers,
  products,
  queueCount,
  refreshing,
  onRefresh,
  onNavigate,
}) {
  const stats = dashboard?.stats || {
    total_accounts: customers.length,
    blocked_accounts: customers.filter((c) => c.is_blocked).length,
    total_products: products.length,
    critical_stock_count: products.filter((p) => Number(p.total_stock || 0) <= Number(p.critical_stock || 0)).length,
    total_receivables: customers.reduce((s, c) => s + Math.max(0, Number(c.current_balance || 0)), 0),
    pending_orders: 0,
  };

  const shortcuts = getMenuForRole(user?.role).filter((m) => m.key !== 'dashboard');
  const recentOrders = dashboard?.recent_orders || [];

  return (
    <ScrollView
      contentContainerStyle={commonStyles.scroll}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      <View style={commonStyles.card}>
        <Text style={{ fontSize: 17, fontWeight: '800', color: COLORS.navy }}>
          Hoş Geldiniz, {user?.name}
        </Text>
        <Text style={commonStyles.rowSub}>
          Demirtaş Yapı Market • Rol: {user?.role_display || user?.role}
          {tcmbEur?.rate ? ` • TCMB EUR: ₺${formatMoney(tcmbEur.rate)}` : ''}
        </Text>
        {queueCount > 0 && (
          <TouchableOpacity
            style={{
              marginTop: 8,
              backgroundColor: COLORS.amberSoft,
              padding: 8,
              borderRadius: 6,
            }}
            onPress={() => onNavigate('trade')}
          >
            <Text style={{ color: '#92400e', fontWeight: '700', fontSize: 12 }}>
              🟠 Çevrimdışı kuyrukta bekleyen {queueCount} sipariş var — Görmek için dokunun
            </Text>
          </TouchableOpacity>
        )}
      </View>

      {/* 4 Web-Parity KPI Kartları */}
      <View style={commonStyles.kpiGrid}>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#1d4ed8' }]}>
          <Text style={commonStyles.kpiLabel}>Toplam Cari Hesap</Text>
          <Text style={commonStyles.kpiVal}>{stats.total_accounts}</Text>
          <Text style={commonStyles.kpiSub}>Bloke: {stats.blocked_accounts}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#0f766e' }]}>
          <Text style={commonStyles.kpiLabel}>Aktif Ürün Kartı</Text>
          <Text style={commonStyles.kpiVal}>{stats.total_products}</Text>
          <Text style={commonStyles.kpiSub}>Kritik Stok: {stats.critical_stock_count}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#b91c1c' }]}>
          <Text style={commonStyles.kpiLabel}>Açık Alacak (TRY)</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(stats.total_receivables)}</Text>
          <Text style={commonStyles.kpiSub}>Müşteri borç toplamı</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#b45309' }]}>
          <Text style={commonStyles.kpiLabel}>Patron Onayı Bekleyen</Text>
          <Text style={commonStyles.kpiVal}>{stats.pending_orders}</Text>
          <Text style={commonStyles.kpiSub}>Risk limiti aşımı</Text>
        </View>
      </View>

      {/* Hızlı Modül Kısayolları */}
      <View style={commonStyles.card}>
        <Text style={commonStyles.sectionTitle}>Modüllere Hızlı Erişim</Text>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          {shortcuts.map((sc) => (
            <TouchableOpacity
              key={sc.key}
              style={{
                width: '48.5%',
                backgroundColor: sc.highlight === 'amber' ? COLORS.amberSoft : sc.highlight === 'cyan' ? COLORS.infoSoft : '#f8fafc',
                borderWidth: 1,
                borderColor: sc.highlight === 'amber' ? COLORS.amber : sc.highlight === 'cyan' ? COLORS.info : COLORS.border,
                borderRadius: 10,
                padding: 12,
              }}
              onPress={() => onNavigate(sc.key)}
            >
              <Text style={{ fontSize: 18 }}>{sc.icon}</Text>
              <Text style={{ fontWeight: '700', fontSize: 13, color: COLORS.navy, marginTop: 4 }}>
                {sc.label}
              </Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>

      {/* Son Siparişler */}
      <View style={commonStyles.card}>
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 }}>
          <Text style={commonStyles.sectionTitle}>Son Siparişler</Text>
          <TouchableOpacity onPress={() => onNavigate('trade')}>
            <Text style={{ color: '#2563eb', fontWeight: '700', fontSize: 12 }}>Tümünü Gör →</Text>
          </TouchableOpacity>
        </View>
        {recentOrders.length === 0 ? (
          <Text style={commonStyles.emptyText}>Henüz sipariş kaydı bulunmuyor.</Text>
        ) : (
          recentOrders.map((o) => {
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
              </View>
            );
          })
        )}
      </View>
    </ScrollView>
  );
}
