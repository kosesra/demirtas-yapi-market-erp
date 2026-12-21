import React, { useMemo, useState } from 'react';
import { ScrollView, View, Text, TextInput, RefreshControl } from 'react-native';
import { COLORS, commonStyles } from '../theme';
import { formatMoney } from '../units';

export default function AgingScreen({ agingData, refreshing, onRefresh }) {
  const [search, setSearch] = useState('');
  const totals = agingData?.totals_try || {};
  const rows = agingData?.rows || [];

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return rows;
    return rows.filter(
      (r) => String(r.name || '').toLowerCase().includes(q) || String(r.code || '').toLowerCase().includes(q)
    );
  }, [rows, search]);

  return (
    <ScrollView
      contentContainerStyle={commonStyles.scroll}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      <View style={commonStyles.kpiGrid}>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#0284c7' }]}>
          <Text style={commonStyles.kpiLabel}>Vadesi Gelmemiş</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(totals.not_due || 0)}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#0f766e' }]}>
          <Text style={commonStyles.kpiLabel}>0 – 30 Gün</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(totals['0_30'] || 0)}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#d97706' }]}>
          <Text style={commonStyles.kpiLabel}>31 – 90 Gün</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney((totals['31_60'] || 0) + (totals['61_90'] || 0))}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#dc2626' }]}>
          <Text style={commonStyles.kpiLabel}>90+ Gün Kritik</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(totals['90_plus'] || 0)}</Text>
        </View>
      </View>

      <View style={commonStyles.card}>
        <Text style={commonStyles.sectionTitle}>FIFO Müşteri Yaşlandırma ({agingData?.total_rows || rows.length})</Text>
        <TextInput
          style={commonStyles.input}
          placeholder="Müşteri ara..."
          placeholderTextColor={COLORS.muted}
          value={search}
          onChangeText={setSearch}
        />
        {filtered.length === 0 ? (
          <Text style={commonStyles.emptyText}>Yaşlandırma kaydı bulunamadı.</Text>
        ) : (
          filtered.map((r) => (
            <View key={r.account_id} style={commonStyles.row}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                <Text style={[commonStyles.rowTitle, { flex: 1, marginRight: 6 }]} numberOfLines={1}>
                  {r.code} — {r.name}
                </Text>
                <Text style={{ fontWeight: '800', color: COLORS.danger }}>₺{formatMoney(r.total)}</Text>
              </View>
              <Text style={commonStyles.rowSub}>
                0-30: ₺{formatMoney(r.buckets?.['0_30'] || 0)} | 31-60: ₺{formatMoney(r.buckets?.['31_60'] || 0)} | 61-90: ₺
                {formatMoney(r.buckets?.['61_90'] || 0)} | 90+: ₺{formatMoney(r.buckets?.['90_plus'] || 0)}
              </Text>
            </View>
          ))
        )}
      </View>
    </ScrollView>
  );
}
