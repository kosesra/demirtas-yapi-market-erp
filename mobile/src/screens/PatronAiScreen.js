import React, { useState } from 'react';
import {
  ScrollView,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  RefreshControl,
} from 'react-native';
import { COLORS, commonStyles } from '../theme';
import { formatMoney } from '../units';

const QUICK_PROMPTS = [
  'Bu ay en çok borcu olan 5 müşteri kim?',
  'Geçen haftaya göre çimento satışı ne durumda?',
  'Kritik stoktaki ürünler hangileri?',
  'Euro tedarikçi bakiyesi ve TCMB kuru nedir?',
  'Önümüzdeki 30 günün nakit akışı nasıl?',
];

export default function PatronAiScreen({ patronData, apiFetch, isOnline, refreshing, onRefresh }) {
  const [question, setQuestion] = useState('');
  const [asking, setAsking] = useState(false);
  const [messages, setMessages] = useState([
    {
      id: 'welcome',
      role: 'ai',
      text: 'Merhaba, ben Vetra Zeka. İşletmenizin canlı verileri hakkında Türkçe soru sorabilirsiniz (salt-okunur korumalıdır).',
    },
  ]);

  const metrics = patronData?.metrics || {};
  const overdue = patronData?.overdue_summary || {};
  const cashFlow = patronData?.cash_flow || {};

  async function askQuestion(customText) {
    const q = String(customText || question).trim();
    if (!q) return;
    if (!isOnline) {
      setMessages((p) => [...p, { id: `err-${Date.now()}`, role: 'ai', text: 'Vetra Zeka için internet bağlantısı gereklidir.' }]);
      return;
    }

    setMessages((p) => [...p, { id: `u-${Date.now()}`, role: 'user', text: q }]);
    if (!customText) setQuestion('');
    setAsking(true);

    try {
      const res = await apiFetch('/api/patron/ask-ai', {
        method: 'POST',
        body: JSON.stringify({ question: q }),
      });
      setMessages((p) => [
        ...p,
        { id: `a-${Date.now()}`, role: 'ai', text: res.answer || 'Yanıt alınamadı.', mode: res.mode },
      ]);
    } catch (e) {
      setMessages((p) => [...p, { id: `e-${Date.now()}`, role: 'ai', text: e.message || 'Bağlantı hatası oluştu.' }]);
    } finally {
      setAsking(false);
    }
  }

  return (
    <ScrollView
      contentContainerStyle={commonStyles.scroll}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
    >
      {/* 4 Patron KPI Kartları */}
      <View style={commonStyles.kpiGrid}>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#1d4ed8' }]}>
          <Text style={commonStyles.kpiLabel}>Bugünkü Satış</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(metrics.daily_sales || 0)}</Text>
          <Text style={commonStyles.kpiSub}>Bu Ay: ₺{formatMoney(metrics.monthly_sales || 0)}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#15803d' }]}>
          <Text style={commonStyles.kpiLabel}>Bugünkü Tahsilat</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(metrics.daily_collections || 0)}</Text>
          <Text style={commonStyles.kpiSub}>Bu Ay: ₺{formatMoney(metrics.monthly_collections || 0)}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#dc2626' }]}>
          <Text style={commonStyles.kpiLabel}>Vadesi Geçmiş Alacak</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(overdue.overdue_total || 0)}</Text>
          <Text style={commonStyles.kpiSub}>90+ Gün: ₺{formatMoney(overdue.over_90_total || 0)}</Text>
        </View>
        <View style={[commonStyles.kpiCard, { backgroundColor: '#d97706' }]}>
          <Text style={commonStyles.kpiLabel}>30G Nakit Akışı</Text>
          <Text style={commonStyles.kpiVal}>₺{formatMoney(cashFlow.total_expected_30d || 0)}</Text>
          <Text style={commonStyles.kpiSub}>
            Fatura: ₺{formatMoney(cashFlow.expected_from_invoices || 0)} | Çek: ₺{formatMoney(cashFlow.expected_from_checks || 0)}
          </Text>
        </View>
      </View>

      {/* Vetra Zeka Canlı Sohbet */}
      <View style={commonStyles.card}>
        <View style={commonStyles.cardHeaderDark}>
          <Text style={commonStyles.cardHeaderTitle}>🤖 Vetra Zeka</Text>
          <View style={{ backgroundColor: '#0284c7', paddingHorizontal: 8, paddingVertical: 2, borderRadius: 4 }}>
            <Text style={{ color: '#fff', fontSize: 10, fontWeight: '700' }}>Salt-Okunur • Gemini</Text>
          </View>
        </View>

        <View style={{ backgroundColor: '#f8fafc', borderRadius: 8, padding: 10, marginBottom: 10 }}>
          {messages.map((m) => (
            <View
              key={m.id}
              style={{
                marginBottom: 8,
                padding: 8,
                borderRadius: 8,
                backgroundColor: m.role === 'user' ? '#dbeafe' : '#ffffff',
                borderWidth: 1,
                borderColor: m.role === 'user' ? '#93c5fd' : COLORS.border,
              }}
            >
              <Text style={{ fontSize: 11, fontWeight: '800', color: m.role === 'user' ? '#1d4ed8' : COLORS.amber }}>
                {m.role === 'user' ? 'Siz' : 'Vetra Zeka'}
              </Text>
              <Text style={{ fontSize: 12.5, color: COLORS.text, marginTop: 2 }}>{m.text}</Text>
            </View>
          ))}
          {asking && <ActivityIndicator color={COLORS.amber} style={{ marginVertical: 6 }} />}
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 8 }}>
          {QUICK_PROMPTS.map((qp) => (
            <TouchableOpacity
              key={qp}
              style={[commonStyles.pill, { marginRight: 6 }]}
              onPress={() => askQuestion(qp)}
            >
              <Text style={commonStyles.pillText}>{qp}</Text>
            </TouchableOpacity>
          ))}
        </ScrollView>

        <View style={{ flexDirection: 'row', gap: 8 }}>
          <TextInput
            style={[commonStyles.input, { flex: 1, marginBottom: 0 }]}
            placeholder="Doğal dille sorunuzu yazın..."
            placeholderTextColor={COLORS.muted}
            value={question}
            onChangeText={setQuestion}
            onSubmitEditing={() => askQuestion()}
          />
          <TouchableOpacity
            style={[commonStyles.primaryBtn, { justifyContent: 'center' }]}
            onPress={() => askQuestion()}
            disabled={asking}
          >
            <Text style={commonStyles.btnText}>Sor</Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* En Yüksek Vadesi Geçen Alacaklar */}
      <View style={commonStyles.card}>
        <Text style={commonStyles.sectionTitle}>Vadesi Geçmiş En Yüksek 5 Alacak</Text>
        {(overdue.top_overdue || []).map((r) => (
          <View key={r.account_id} style={[commonStyles.row, { flexDirection: 'row', justifyContent: 'space-between' }]}>
            <Text style={[commonStyles.rowTitle, { flex: 1 }]} numberOfLines={1}>
              {r.name}
            </Text>
            <Text style={{ fontWeight: '800', color: COLORS.danger }}>₺{formatMoney(r.overdue_total)}</Text>
          </View>
        ))}
      </View>
    </ScrollView>
  );
}
