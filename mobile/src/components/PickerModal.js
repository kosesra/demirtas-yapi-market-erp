import React, { useMemo, useState } from 'react';
import {
  Modal,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  FlatList,
  StyleSheet,
  SafeAreaView,
} from 'react-native';
import { COLORS } from '../theme';

/**
 * Web'deki <select> açılır menülerinin mobilde aranabilir, hızlı karşılığı.
 */
export default function PickerModal({
  label,
  placeholder = 'Seçiniz...',
  selectedLabel,
  items = [],
  selectedValue,
  onSelect,
  searchable = true,
  emptyText = 'Kayıt bulunamadı.',
}) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return items.slice(0, 80);
    return items
      .filter(
        (it) =>
          String(it.label || '').toLowerCase().includes(q) ||
          String(it.subtitle || '').toLowerCase().includes(q)
      )
      .slice(0, 80);
  }, [items, query]);

  return (
    <View style={{ marginBottom: 8 }}>
      {label ? <Text style={styles.label}>{label}</Text> : null}
      <TouchableOpacity style={styles.trigger} onPress={() => setOpen(true)} activeOpacity={0.75}>
        <Text style={[styles.triggerText, !selectedLabel && { color: COLORS.muted }]} numberOfLines={1}>
          {selectedLabel || placeholder}
        </Text>
        <Text style={styles.chevron}>▼</Text>
      </TouchableOpacity>

      <Modal visible={open} animationType="slide" transparent onRequestClose={() => setOpen(false)}>
        <View style={styles.backdrop}>
          <SafeAreaView style={styles.sheet}>
            <View style={styles.header}>
              <Text style={styles.headerTitle}>{label || placeholder}</Text>
              <TouchableOpacity onPress={() => setOpen(false)} style={styles.closeBtn}>
                <Text style={styles.closeText}>✕ Kapat</Text>
              </TouchableOpacity>
            </View>

            {searchable && (
              <TextInput
                style={styles.searchInput}
                placeholder="Ara..."
                placeholderTextColor={COLORS.muted}
                value={query}
                onChangeText={setQuery}
                autoFocus={false}
              />
            )}

            <FlatList
              data={filtered}
              keyExtractor={(item, idx) => `${item.value}-${idx}`}
              keyboardShouldPersistTaps="handled"
              ListEmptyComponent={<Text style={styles.empty}>{emptyText}</Text>}
              renderItem={({ item }) => {
                const active = String(item.value) === String(selectedValue);
                return (
                  <TouchableOpacity
                    style={[styles.option, active && styles.optionActive]}
                    onPress={() => {
                      onSelect(item.value, item);
                      setOpen(false);
                      setQuery('');
                    }}
                  >
                    <View style={{ flex: 1 }}>
                      <Text style={[styles.optTitle, item.danger && { color: COLORS.danger }]}>
                        {item.label}
                      </Text>
                      {item.subtitle ? <Text style={styles.optSub}>{item.subtitle}</Text> : null}
                    </View>
                    {active ? <Text style={styles.check}>✓</Text> : null}
                  </TouchableOpacity>
                );
              }}
            />
          </SafeAreaView>
        </View>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  label: { fontSize: 12, fontWeight: '600', color: '#334155', marginBottom: 4, marginTop: 4 },
  trigger: {
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: 8,
    paddingHorizontal: 12,
    paddingVertical: 11,
    backgroundColor: '#fff',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  triggerText: { fontSize: 13.5, color: COLORS.text, fontWeight: '600', flex: 1, marginRight: 8 },
  chevron: { fontSize: 11, color: COLORS.muted },
  backdrop: { flex: 1, backgroundColor: 'rgba(15, 23, 42, 0.55)', justifyContent: 'flex-end' },
  sheet: {
    backgroundColor: '#fff',
    borderTopLeftRadius: 16,
    borderTopRightRadius: 16,
    maxHeight: '82%',
    paddingBottom: 16,
  },
  header: {
    backgroundColor: COLORS.navy,
    borderTopLeftRadius: 16,
    borderTopRightRadius: 16,
    paddingHorizontal: 16,
    paddingVertical: 13,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  headerTitle: { color: '#fff', fontWeight: '700', fontSize: 15 },
  closeBtn: { paddingHorizontal: 10, paddingVertical: 4, backgroundColor: '#334155', borderRadius: 6 },
  closeText: { color: '#fff', fontWeight: '700', fontSize: 12 },
  searchInput: {
    margin: 12,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: 8,
    paddingHorizontal: 12,
    paddingVertical: 9,
    fontSize: 14,
    color: COLORS.text,
    backgroundColor: '#f8fafc',
  },
  option: {
    paddingHorizontal: 16,
    paddingVertical: 11,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
    flexDirection: 'row',
    alignItems: 'center',
  },
  optionActive: { backgroundColor: COLORS.amberSoft },
  optTitle: { fontSize: 13.5, fontWeight: '700', color: COLORS.text },
  optSub: { fontSize: 11.5, color: COLORS.muted, marginTop: 2 },
  check: { color: COLORS.amber, fontWeight: '800', fontSize: 16, marginLeft: 8 },
  empty: { textAlign: 'center', color: COLORS.muted, padding: 24, fontSize: 13 },
});
