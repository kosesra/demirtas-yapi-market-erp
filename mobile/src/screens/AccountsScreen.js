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
import { formatMoney } from '../units';

export default function AccountsScreen({ accounts, user, apiFetch, isOnline, onRefresh }) {
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState('all'); // all, customer, supplier, eur, blocked
  const [detail, setDetail] = useState(null);
  const [detailLoading, setDetailLoading] = useState(false);

  // Tedarikçi / Cari ödeme formu
  const [payAmount, setPayAmount] = useState('');
  const [payDesc, setPayDesc] = useState('');
  const [savingPay, setSavingPay] = useState(false);

  const canManage = user?.role === 'patron' || user?.role === 'muhasebe';

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return accounts
      .filter((a) => {
        if (filter === 'customer' && a.type !== 'customer') return false;
        if (filter === 'supplier' && a.type !== 'supplier') return false;
        if (filter === 'eur' && a.currency !== 'EUR') return false;
        if (filter === 'blocked' && !a.is_blocked) return false;
        if (!q) return true;
        return (
          String(a.name).toLowerCase().includes(q) ||
          String(a.code).toLowerCase().includes(q) ||
          String(a.city || '').toLowerCase().includes(q)
        );
      })
      .slice(0, 120);
  }, [accounts, search, filter]);

  async function openDetail(acc) {
    setDetail({ account: acc, current_balance: acc.current_balance, transactions: [], fx_summary: null });
    if (!isOnline) return;
    setDetailLoading(true);
    try {
      const data = await apiFetch(`/api/accounts/${acc.id}`);
      setDetail(data);
    } catch (e) {
      Alert.alert('Bilgi', e.message || 'Cari hareketler yüklenemedi.');
    } finally {
      setDetailLoading(false);
    }
  }

  async function submitPayment() {
    if (!detail?.account) return;
    const amt = parseFloat(payAmount.replace(',', '.'));
    if (!amt || amt <= 0) return Alert.alert('Uyarı', 'Geçerli bir ödeme tutarı girin.');
    setSavingPay(true);
    try {
      const res = await apiFetch(`/api/accounts/${detail.account.id}/payment`, {
        method: 'POST',
        body: JSON.stringify({
          amount: amt,
          transaction_date: new Date().toISOString().slice(0, 10),
          description: payDesc,
        }),
      });
      Alert.alert('Başarılı', res.message || 'Ödeme kaydedildi.');
      setPayAmount('');
      setPayDesc('');
      await openDetail(detail.account);
      onRefresh();
    } catch (e) {
      Alert.alert('Hata', e.message || 'Ödeme kaydedilemedi.');
    } finally {
      setSavingPay(false);
    }
  }

  return (
    <View style={commonStyles.screen}>
      <View style={{ padding: 12, paddingBottom: 4 }}>
        <TextInput
          style={commonStyles.input}
          placeholder="Cari adı, kodu veya il ara..."
          placeholderTextColor={COLORS.muted}
          value={search}
          onChangeText={setSearch}
        />
        <View style={commonStyles.pillRow}>
          {[
            ['all', `Tümü (${accounts.length})`],
            ['customer', 'Müşteri'],
            ['supplier', 'Tedarikçi'],
            ['eur', 'EUR'],
            ['blocked', 'Bloke'],
          ].map(([k, lbl]) => (
            <TouchableOpacity
              key={k}
              style={[commonStyles.pill, filter === k && commonStyles.pillActive]}
              onPress={() => setFilter(k)}
            >
              <Text style={filter === k ? commonStyles.pillTextActive : commonStyles.pillText}>{lbl}</Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>

      <FlatList
        data={filtered}
        keyExtractor={(it) => String(it.id)}
        contentContainerStyle={{ paddingHorizontal: 12, paddingBottom: 30 }}
        ListEmptyComponent={<Text style={commonStyles.emptyText}>Kriterlere uygun cari bulunamadı.</Text>}
        renderItem={({ item }) => (
          <TouchableOpacity style={commonStyles.card} onPress={() => openDetail(item)} activeOpacity={0.75}>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' }}>
              <View style={{ flex: 1, marginRight: 8 }}>
                <Text style={commonStyles.rowTitle}>
                  {item.code} — {item.name}
                </Text>
                <Text style={commonStyles.rowSub}>
                  {item.type === 'customer' ? 'Müşteri' : 'Tedarikçi'} • {item.city || '-'} • {item.currency}
                </Text>
              </View>
              <View style={{ alignItems: 'flex-end' }}>
                <Text
                  style={{
                    fontWeight: '800',
                    fontSize: 13.5,
                    color: item.current_balance > 0 ? COLORS.danger : item.current_balance < 0 ? COLORS.success : COLORS.text,
                  }}
                >
                  {formatMoney(item.current_balance)} {item.currency}
                </Text>
                <Text style={commonStyles.rowSub}>
                  Limit: {item.is_unlimited_risk ? 'Limitsiz' : item.risk_limit !== null ? `${formatMoney(item.risk_limit)}` : '-'}
                </Text>
              </View>
            </View>
            {item.is_blocked ? (
              <View style={[commonStyles.badge, { backgroundColor: COLORS.dangerSoft, marginTop: 6 }]}>
                <Text style={[commonStyles.badgeText, { color: COLORS.danger }]}>
                  ⛔ BLOKE CARİ: {item.notes || 'Konkordato / Kapalı'}
                </Text>
              </View>
            ) : null}
          </TouchableOpacity>
        )}
      />

      {/* Cari Detay & Ekstre Modal */}
      <Modal visible={Boolean(detail)} animationType="slide" onRequestClose={() => setDetail(null)}>
        <SafeAreaView style={commonStyles.screen}>
          <View
            style={{
              backgroundColor: COLORS.navy,
              padding: 14,
              flexDirection: 'row',
              justifyContent: 'space-between',
              alignItems: 'center',
            }}
          >
            <View style={{ flex: 1, marginRight: 8 }}>
              <Text style={{ color: '#fff', fontWeight: '800', fontSize: 15 }} numberOfLines={1}>
                {detail?.account?.name}
              </Text>
              <Text style={{ color: '#fbbf24', fontSize: 11.5 }}>
                {detail?.account?.code} • {detail?.account?.currency} • VKN: {detail?.account?.tax_number || '-'}
              </Text>
            </View>
            <TouchableOpacity
              onPress={() => setDetail(null)}
              style={{ backgroundColor: '#334155', paddingHorizontal: 12, paddingVertical: 6, borderRadius: 6 }}
            >
              <Text style={{ color: '#fff', fontWeight: '700' }}>✕ Kapat</Text>
            </TouchableOpacity>
          </View>

          <ScrollView contentContainerStyle={commonStyles.scroll}>
            <View style={commonStyles.card}>
              <Text style={commonStyles.rowSub}>Güncel Net Bakiye</Text>
              <Text style={{ fontSize: 22, fontWeight: '800', color: COLORS.navy, marginTop: 2 }}>
                {formatMoney(detail?.current_balance || 0)} {detail?.account?.currency}
              </Text>
              {detail?.fx_summary && (
                <View style={{ marginTop: 8, backgroundColor: COLORS.infoSoft, padding: 10, borderRadius: 8 }}>
                  <Text style={{ fontWeight: '700', color: COLORS.navy, fontSize: 12.5 }}>
                    TCMB Canlı EUR Kuru: ₺{formatMoney(detail.fx_summary.eur_rate)} ({detail.fx_summary.eur_date})
                  </Text>
                  <Text style={commonStyles.rowSub}>
                    Güncel TL Karşılığı: ₺{formatMoney(detail.fx_summary.current_try)} | Kur Farkı: ₺
                    {formatMoney(detail.fx_summary.fx_diff_try)}
                  </Text>
                </View>
              )}
            </View>

            {canManage && isOnline && detail?.account?.type === 'supplier' && (
              <View style={commonStyles.card}>
                <Text style={commonStyles.sectionTitle}>Tedarikçi Ödemesi Gir ({detail.account.currency})</Text>
                <TextInput
                  style={commonStyles.input}
                  placeholder={`Ödeme tutarı (${detail.account.currency})`}
                  keyboardType="decimal-pad"
                  value={payAmount}
                  onChangeText={setPayAmount}
                />
                <TextInput
                  style={commonStyles.input}
                  placeholder="Açıklama (opsiyonel)"
                  value={payDesc}
                  onChangeText={setPayDesc}
                />
                <TouchableOpacity style={commonStyles.successBtn} onPress={submitPayment} disabled={savingPay}>
                  <Text style={commonStyles.btnText}>{savingPay ? 'Kaydediliyor...' : 'Ödemeyi Kaydet'}</Text>
                </TouchableOpacity>
              </View>
            )}

            <View style={commonStyles.card}>
              <Text style={commonStyles.sectionTitle}>Cari Hesap Ekstresi (Hareketler)</Text>
              {detailLoading ? (
                <ActivityIndicator color={COLORS.amber} style={{ marginVertical: 20 }} />
              ) : (detail?.transactions || []).length === 0 ? (
                <Text style={commonStyles.emptyText}>
                  {isOnline ? 'Bu cariye ait hareket bulunmuyor.' : 'Çevrimdışı modda detay hareketler görüntülenemez.'}
                </Text>
              ) : (
                detail.transactions.map((tx) => (
                  <View key={tx.id} style={commonStyles.row}>
                    <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                      <Text style={commonStyles.rowTitle}>{tx.document_no || tx.type}</Text>
                      <Text style={{ fontWeight: '700', fontSize: 12, color: COLORS.navy }}>
                        Bakiye: {formatMoney(tx.running_balance)} {tx.currency}
                      </Text>
                    </View>
                    <Text style={commonStyles.rowSub}>
                      {tx.transaction_date} • Borç: {formatMoney(tx.debit)} | Alacak: {formatMoney(tx.credit)}
                    </Text>
                    {tx.description ? <Text style={commonStyles.rowSub}>{tx.description}</Text> : null}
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
