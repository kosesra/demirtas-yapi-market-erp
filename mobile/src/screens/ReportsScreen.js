import React from 'react';
import { ScrollView, View, Text, RefreshControl } from 'react-native';
import { COLORS, commonStyles } from '../theme';

export default function ReportsScreen({ mode, importData, auditData, refreshing, onRefresh }) {
  if (mode === 'import_report') {
    const counts = importData?.counts || {};
    const logs = importData?.logs || [];

    return (
      <ScrollView
        contentContainerStyle={commonStyles.scroll}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
      >
        <View style={commonStyles.kpiGrid}>
          <View style={[commonStyles.kpiCard, { backgroundColor: '#1d4ed8' }]}>
            <Text style={commonStyles.kpiLabel}>Aktarılan Cari</Text>
            <Text style={commonStyles.kpiVal}>{counts.accounts ?? '-'}</Text>
          </View>
          <View style={[commonStyles.kpiCard, { backgroundColor: '#0f766e' }]}>
            <Text style={commonStyles.kpiLabel}>Aktarılan Ürün</Text>
            <Text style={commonStyles.kpiVal}>{counts.products ?? '-'}</Text>
          </View>
        </View>

        <View style={commonStyles.card}>
          <Text style={commonStyles.sectionTitle}>Excel Aktarım Denetim Kayıtları</Text>
          {logs.length === 0 ? (
            <Text style={commonStyles.emptyText}>Aktarım kaydı bulunamadı.</Text>
          ) : (
            logs.slice(0, 60).map((l) => (
              <View key={l.id} style={commonStyles.row}>
                <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                  <Text style={commonStyles.rowTitle}>
                    {l.sheet_name} #{l.row_number} — {l.record_key || '-'}
                  </Text>
                  <View
                    style={[
                      commonStyles.badge,
                      {
                        backgroundColor:
                          l.status === 'skipped'
                            ? COLORS.dangerSoft
                            : l.status === 'corrected'
                            ? COLORS.amberSoft
                            : COLORS.successSoft,
                      },
                    ]}
                  >
                    <Text
                      style={[
                        commonStyles.badgeText,
                        {
                          color:
                            l.status === 'skipped'
                              ? COLORS.danger
                              : l.status === 'corrected'
                              ? '#92400e'
                              : COLORS.success,
                        },
                      ]}
                    >
                      {l.status}
                    </Text>
                  </View>
                </View>
                {l.reason ? <Text style={commonStyles.rowSub}>{l.reason}</Text> : null}
              </View>
            ))
          )}
        </View>
      </ScrollView>
    );
  }

  const auditLogs = auditData?.logs || [];
  return (
    <ScrollView
      contentContainerStyle={commonStyles.scroll}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      <View style={commonStyles.card}>
        <Text style={commonStyles.sectionTitle}>İşlem Kayıtları (Audit Log — Son {auditLogs.length})</Text>
        {auditLogs.length === 0 ? (
          <Text style={commonStyles.emptyText}>İşlem kaydı bulunamadı.</Text>
        ) : (
          auditLogs.map((log) => (
            <View key={log.id} style={commonStyles.row}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                <Text style={commonStyles.rowTitle}>
                  {log.action} • {log.entity_type} #{log.entity_id || '-'}
                </Text>
                <Text style={commonStyles.rowSub}>{String(log.created_at || '').slice(0, 16)}</Text>
              </View>
              <Text style={commonStyles.rowSub}>
                Kullanıcı: {log.user_name || 'Sistem'} • IP: {log.ip_address || '-'}
              </Text>
            </View>
          ))
        )}
      </View>
    </ScrollView>
  );
}
