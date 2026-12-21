import React, { useState } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  Modal,
  StyleSheet,
  Platform,
  StatusBar,
  ScrollView,
} from 'react-native';
import { COLORS } from '../theme';

export function getMenuForRole(role) {
  const tradeLabel =
    role === 'depo'
      ? 'Sevkiyat & İrsaliye'
      : role === 'satisci'
      ? 'Saha Sipariş'
      : 'Sipariş & Fatura';

  const items = [{ key: 'dashboard', label: 'Ana Panel', icon: '📊' }];

  if (role !== 'depo') {
    items.push({ key: 'accounts', label: 'Cari Hesaplar', icon: '👥' });
  }

  items.push({ key: 'products', label: 'Stok & Depolar', icon: '📦' });
  items.push({ key: 'trade', label: tradeLabel, icon: '🧾', highlight: 'amber' });

  if (role === 'patron' || role === 'muhasebe') {
    items.push({ key: 'aging', label: 'Yaşlandırma', icon: '⏳' });
    items.push({ key: 'import_report', label: 'Aktarım Raporu', icon: '📥' });
  }

  if (role === 'patron') {
    items.push({ key: 'patron', label: 'Patron Paneli & Vetra Zeka', icon: '🤖', highlight: 'cyan' });
    items.push({ key: 'audit', label: 'İşlem Kayıtları', icon: '🛡️' });
  }

  return items;
}

export default function NavBar({
  user,
  activeScreen,
  onNavigate,
  isOnline,
  syncing,
  queueCount,
  onRefresh,
  onLogout,
}) {
  const [menuOpen, setMenuOpen] = useState(false);
  const menuItems = getMenuForRole(user?.role);
  const currentItem = menuItems.find((m) => m.key === activeScreen) || menuItems[0];

  const topPad = Platform.OS === 'android' ? StatusBar.currentHeight || 24 : 0;

  return (
    <>
      <View style={[styles.navbar, { paddingTop: topPad + 10 }]}>
        <TouchableOpacity style={styles.menuBtn} onPress={() => setMenuOpen(true)} activeOpacity={0.75}>
          <Text style={styles.menuIcon}>☰</Text>
        </TouchableOpacity>

        <TouchableOpacity style={styles.brandWrap} onPress={() => setMenuOpen(true)} activeOpacity={0.8}>
          <View style={styles.vBadge}>
            <Text style={styles.vText}>V</Text>
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.brandTitle} numberOfLines={1}>
              Vetra ERP
            </Text>
            <Text style={styles.screenSub} numberOfLines={1}>
              {currentItem?.label} ▾
            </Text>
          </View>
        </TouchableOpacity>

        <View style={styles.rightWrap}>
          <View style={[styles.netPill, isOnline ? styles.netOn : styles.netOff]}>
            <Text style={styles.netText}>
              {syncing ? '🔄' : isOnline ? '🟢' : '🟠'}
              {queueCount > 0 ? ` ${queueCount}` : ''}
            </Text>
          </View>
          <View style={styles.roleBadge}>
            <Text style={styles.roleText} numberOfLines={1}>
              {user?.role_display || user?.role}
            </Text>
          </View>
        </View>
      </View>

      {/* Açılır Menü (Web Navbar'ın birebir mobil karşılığı) */}
      <Modal visible={menuOpen} animationType="fade" transparent onRequestClose={() => setMenuOpen(false)}>
        <View style={styles.drawerBackdrop}>
          <View style={[styles.drawer, { paddingTop: topPad + 14 }]}>
            <View style={styles.drawerHead}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                <View style={styles.vBadgeLg}>
                  <Text style={styles.vTextLg}>V</Text>
                </View>
                <View>
                  <Text style={styles.drawerBrand}>Vetra ERP</Text>
                  <Text style={styles.drawerSub}>Demirtaş Yapı Market</Text>
                </View>
              </View>
              <TouchableOpacity onPress={() => setMenuOpen(false)} style={styles.closeX}>
                <Text style={{ color: '#fff', fontWeight: '700', fontSize: 16 }}>✕</Text>
              </TouchableOpacity>
            </View>

            <View style={styles.userCard}>
              <Text style={styles.userName}>{user?.name}</Text>
              <Text style={styles.userEmail}>{user?.email}</Text>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 6 }}>
                <View style={styles.roleBadge}>
                  <Text style={styles.roleText}>{user?.role_display || user?.role}</Text>
                </View>
                <Text style={{ color: isOnline ? '#4ade80' : '#fbbf24', fontSize: 11.5, fontWeight: '700' }}>
                  {isOnline ? '● Çevrimiçi' : '● Çevrimdışı Mod'}
                </Text>
              </View>
            </View>

            <ScrollView style={{ flex: 1, marginTop: 8 }}>
              {menuItems.map((item) => {
                const active = activeScreen === item.key;
                const textColor =
                  item.highlight === 'amber'
                    ? '#fbbf24'
                    : item.highlight === 'cyan'
                    ? '#38bdf8'
                    : '#f8fafc';
                return (
                  <TouchableOpacity
                    key={item.key}
                    style={[styles.drawerItem, active && styles.drawerItemActive]}
                    onPress={() => {
                      setMenuOpen(false);
                      onNavigate(item.key);
                    }}
                  >
                    <Text style={styles.drawerIcon}>{item.icon}</Text>
                    <Text style={[styles.drawerLabel, { color: textColor }, active && { fontWeight: '800' }]}>
                      {item.label}
                    </Text>
                    {item.key === 'trade' && queueCount > 0 ? (
                      <View style={styles.qBadge}>
                        <Text style={styles.qBadgeText}>{queueCount}</Text>
                      </View>
                    ) : null}
                  </TouchableOpacity>
                );
              })}
            </ScrollView>

            <View style={styles.drawerFooter}>
              <TouchableOpacity
                style={styles.syncBtn}
                onPress={() => {
                  setMenuOpen(false);
                  onRefresh();
                }}
              >
                <Text style={styles.syncBtnText}>🔄 Verileri Yenile / Eşitle</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.logoutBtn}
                onPress={() => {
                  setMenuOpen(false);
                  onLogout();
                }}
              >
                <Text style={styles.logoutBtnText}>Çıkış Yap</Text>
              </TouchableOpacity>
            </View>
          </View>
          <TouchableOpacity style={{ flex: 1 }} onPress={() => setMenuOpen(false)} />
        </View>
      </Modal>
    </>
  );
}

const styles = StyleSheet.create({
  navbar: {
    backgroundColor: COLORS.navy,
    paddingHorizontal: 12,
    paddingBottom: 11,
    flexDirection: 'row',
    alignItems: 'center',
    borderBottomWidth: 2,
    borderBottomColor: COLORS.amber,
  },
  menuBtn: {
    width: 38,
    height: 38,
    borderRadius: 8,
    backgroundColor: COLORS.navyLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 10,
  },
  menuIcon: { color: '#fff', fontSize: 20, fontWeight: '700' },
  brandWrap: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 8 },
  vBadge: {
    width: 28,
    height: 28,
    borderRadius: 7,
    backgroundColor: COLORS.amber,
    alignItems: 'center',
    justifyContent: 'center',
  },
  vText: { color: '#fff', fontWeight: '900', fontSize: 16 },
  brandTitle: { color: '#fff', fontWeight: '800', fontSize: 14 },
  screenSub: { color: '#fbbf24', fontSize: 11.5, fontWeight: '700' },
  rightWrap: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  netPill: { paddingHorizontal: 7, paddingVertical: 4, borderRadius: 12 },
  netOn: { backgroundColor: '#14532d' },
  netOff: { backgroundColor: '#92400e' },
  netText: { color: '#fff', fontSize: 11, fontWeight: '700' },
  roleBadge: {
    backgroundColor: COLORS.amberBright,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 6,
    maxWidth: 96,
  },
  roleText: { color: COLORS.navy, fontWeight: '800', fontSize: 10.5 },
  drawerBackdrop: {
    flex: 1,
    flexDirection: 'row',
    backgroundColor: 'rgba(0,0,0,0.55)',
  },
  drawer: {
    width: '80%',
    maxWidth: 320,
    backgroundColor: COLORS.navy,
    paddingHorizontal: 14,
    paddingBottom: 20,
  },
  drawerHead: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: '#334155',
  },
  vBadgeLg: {
    width: 36,
    height: 36,
    borderRadius: 9,
    backgroundColor: COLORS.amber,
    alignItems: 'center',
    justifyContent: 'center',
  },
  vTextLg: { color: '#fff', fontWeight: '900', fontSize: 20 },
  drawerBrand: { color: '#fff', fontWeight: '800', fontSize: 17 },
  drawerSub: { color: '#94a3b8', fontSize: 11 },
  closeX: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: COLORS.navyLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  userCard: {
    backgroundColor: COLORS.navyLight,
    borderRadius: 10,
    padding: 12,
    marginTop: 12,
  },
  userName: { color: '#fff', fontWeight: '700', fontSize: 14 },
  userEmail: { color: '#94a3b8', fontSize: 11.5, marginTop: 2 },
  drawerItem: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 12,
    paddingHorizontal: 10,
    borderRadius: 8,
    marginBottom: 4,
  },
  drawerItemActive: {
    backgroundColor: '#1e293b',
    borderLeftWidth: 3,
    borderLeftColor: COLORS.amberBright,
  },
  drawerIcon: { fontSize: 17, marginRight: 10 },
  drawerLabel: { fontSize: 14, fontWeight: '600', flex: 1 },
  qBadge: {
    backgroundColor: COLORS.amber,
    borderRadius: 10,
    paddingHorizontal: 7,
    paddingVertical: 2,
  },
  qBadgeText: { color: '#fff', fontWeight: '800', fontSize: 11 },
  drawerFooter: {
    borderTopWidth: 1,
    borderTopColor: '#334155',
    paddingTop: 12,
    gap: 8,
  },
  syncBtn: {
    backgroundColor: '#334155',
    paddingVertical: 10,
    borderRadius: 8,
    alignItems: 'center',
  },
  syncBtnText: { color: '#fff', fontWeight: '700', fontSize: 13 },
  logoutBtn: {
    borderWidth: 1,
    borderColor: '#f87171',
    paddingVertical: 10,
    borderRadius: 8,
    alignItems: 'center',
  },
  logoutBtnText: { color: '#fca5a5', fontWeight: '700', fontSize: 13 },
});
