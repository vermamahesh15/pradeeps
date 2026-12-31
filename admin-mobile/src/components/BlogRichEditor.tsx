import { StyleSheet, TextInput, View } from 'react-native';

type Props = { value: string; onChange: (html: string) => void };

export default function BlogRichEditor({ value, onChange }: Props) {
  return <View style={styles.card}><TextInput multiline value={value} onChangeText={onChange} placeholder="Write your full article here…" placeholderTextColor="#94A099" textAlignVertical="top" style={styles.input} /></View>;
}

const styles = StyleSheet.create({ card: { borderWidth: 1, borderColor: '#DEE6E0', borderRadius: 12, overflow: 'hidden', backgroundColor: '#FBFCFB' }, input: { minHeight: 320, padding: 12, color: '#243B2F', fontSize: 16, lineHeight: 25 } });
