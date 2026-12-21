import { StyleSheet } from 'react-native';

export const COLORS = {
  navy: '#0f172a',
  navyLight: '#1e293b',
  amber: '#d97706',
  amberBright: '#f59e0b',
  amberSoft: '#fef3c7',
  cyan: '#38bdf8',
  bg: '#f1f5f9',
  card: '#ffffff',
  border: '#e2e8f0',
  inputBorder: '#cbd5e1',
  text: '#0f172a',
  muted: '#64748b',
  success: '#16a34a',
  successSoft: '#dcfce7',
  danger: '#dc2626',
  dangerSoft: '#fee2e2',
  info: '#0284c7',
  infoSoft: '#e0f2fe',
};

export const commonStyles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: COLORS.bg },
  scroll: { padding: 12, paddingBottom: 36 },
  card: {
    backgroundColor: COLORS.card,
    borderRadius: 10,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  cardHeaderDark: {
    backgroundColor: COLORS.navy,
    borderTopLeftRadius: 10,
    borderTopRightRadius: 10,
    paddingHorizontal: 14,
    paddingVertical: 10,
    marginHorizontal: -14,
    marginTop: -14,
    marginBottom: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  cardHeaderTitle: { color: '#fff', fontWeight: '700', fontSize: 14 },
  sectionTitle: { fontSize: 15, fontWeight: '700', color: COLORS.text, marginBottom: 8 },
  label: { fontSize: 12, fontWeight: '600', color: '#334155', marginTop: 6, marginBottom: 4 },
  input: {
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: 8,
    paddingHorizontal: 11,
    paddingVertical: 9,
    backgroundColor: '#fff',
    color: COLORS.text,
    marginBottom: 8,
    fontSize: 14,
  },
  primaryBtn: {
    backgroundColor: '#2563eb',
    paddingVertical: 12,
    paddingHorizontal: 14,
    borderRadius: 8,
    alignItems: 'center',
  },
  navyBtn: {
    backgroundColor: COLORS.navy,
    paddingVertical: 12,
    paddingHorizontal: 14,
    borderRadius: 8,
    alignItems: 'center',
  },
  amberBtn: {
    backgroundColor: COLORS.amber,
    paddingVertical: 11,
    paddingHorizontal: 14,
    borderRadius: 8,
    alignItems: 'center',
  },
  successBtn: {
    backgroundColor: COLORS.success,
    paddingVertical: 10,
    paddingHorizontal: 12,
    borderRadius: 8,
    alignItems: 'center',
  },
  dangerBtn: {
    backgroundColor: COLORS.danger,
    paddingVertical: 10,
    paddingHorizontal: 12,
    borderRadius: 8,
    alignItems: 'center',
  },
  btnText: { color: '#fff', fontWeight: '700', fontSize: 13 },
  row: {
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
  },
  rowTitle: { fontSize: 13, fontWeight: '700', color: COLORS.text },
  rowSub: { fontSize: 11.5, color: COLORS.muted, marginTop: 2 },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginBottom: 10 },
  pill: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 18,
    backgroundColor: '#e2e8f0',
  },
  pillActive: { backgroundColor: COLORS.amber },
  pillText: { color: '#1e293b', fontWeight: '600', fontSize: 12 },
  pillTextActive: { color: '#fff', fontWeight: '700', fontSize: 12 },
  badge: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
    alignSelf: 'flex-start',
  },
  badgeText: { fontSize: 11, fontWeight: '700' },
  kpiGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 12 },
  kpiCard: {
    width: '48.5%',
    borderRadius: 10,
    padding: 12,
  },
  kpiLabel: { fontSize: 11, fontWeight: '600', color: 'rgba(255,255,255,0.88)' },
  kpiVal: { fontSize: 17, fontWeight: '800', color: '#fff', marginTop: 4 },
  kpiSub: { fontSize: 10.5, color: 'rgba(255,255,255,0.82)', marginTop: 3 },
  emptyText: { textAlign: 'center', color: COLORS.muted, paddingVertical: 18, fontSize: 13 },
});

export function statusMeta(status) {
  switch (status) {
    case 'pending_approval':
      return { label: 'Patron Onayı Bekliyor', bg: COLORS.dangerSoft, fg: COLORS.danger };
    case 'approved':
      return { label: 'Onaylı', bg: COLORS.infoSoft, fg: COLORS.info };
    case 'partially_shipped':
      return { label: 'Kısmi Sevk', bg: COLORS.amberSoft, fg: '#92400e' };
    case 'completed':
      return { label: 'Tamamlandı', bg: COLORS.successSoft, fg: COLORS.success };
    case 'rejected':
      return { label: 'Reddedildi', bg: '#e2e8f0', fg: '#475569' };
    default:
      return { label: status || '-', bg: '#e2e8f0', fg: '#334155' };
  }
}
