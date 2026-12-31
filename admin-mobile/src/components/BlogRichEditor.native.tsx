import { useRef } from 'react';
import { StyleSheet, View } from 'react-native';
import { actions, RichEditor, RichToolbar } from 'react-native-pell-rich-editor';

type Props = { value: string; onChange: (html: string) => void };

function editorHtml(value: string): string {
  if (/<\/?[a-z][\s\S]*>/i.test(value)) return value;
  return value.split(/\r?\n/).map(line => `<p>${line.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') || '<br>'}</p>`).join('');
}

export default function BlogRichEditor({ value, onChange }: Props) {
  const editorRef = useRef<RichEditor | null>(null);
  return <View style={styles.card}>
    <RichToolbar editor={editorRef} actions={[actions.setBold, actions.setItalic, actions.setUnderline, actions.heading1, actions.heading2, actions.insertBulletsList, actions.insertOrderedList, actions.insertLink, actions.removeFormat, actions.undo, actions.redo]} iconTint="#506A59" selectedIconTint="#176B50" style={styles.toolbar} flatContainerStyle={styles.toolbarContents} />
    <RichEditor ref={editorRef} initialContentHTML={editorHtml(value)} placeholder="Write your full article here…" initialHeight={320} autoCorrect editorStyle={{ backgroundColor: '#FBFCFB', color: '#243B2F', caretColor: '#176B50', placeholderColor: '#94A099', contentCSSText: 'font-size:16px; line-height:1.55; padding:12px;' }} onChange={onChange} style={styles.editor} />
  </View>;
}

const styles = StyleSheet.create({ card: { borderWidth: 1, borderColor: '#DEE6E0', borderRadius: 12, overflow: 'hidden', backgroundColor: '#FBFCFB' }, toolbar: { backgroundColor: '#F0F5F1', borderBottomColor: '#DEE6E0', borderBottomWidth: 1, minHeight: 48 }, toolbarContents: { alignItems: 'center', gap: 1, paddingHorizontal: 5 }, editor: { minHeight: 320 } });
