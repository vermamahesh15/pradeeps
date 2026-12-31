import { router } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Image, RefreshControl, ScrollView, StyleSheet, Text, Pressable, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useAuth } from '../../context/AuthContext';
import { getModule } from '../../lib/api';

type DashboardData = { ok: true; user: { name: string; role: string }; metrics: Record<string, number> };
const modules = [
  { key: 'authors', title: 'Authors & writers', icon: '✍', copy: 'Manage people and admin accounts' },
  { key: 'blogs', title: 'Blogs', icon: '▤', copy: 'Create, edit and publish stories' },
  { key: 'categories', title: 'Categories', icon: '▦', copy: 'Organize blog categories' },
  { key: 'donations', title: 'Donations', icon: '♥', copy: 'Review and verify contributions' },
  { key: 'gallery', title: 'Gallery bank', icon: '▧', copy: 'Manage gallery media' },
  { key: 'newspaper', title: 'Newspaper cuttings', icon: '▥', copy: 'Manage press coverage' },
  { key: 'green_gang_stickers', title: 'Green Gang stickers', icon: '✿', copy: 'Manage sticker artwork' },
  { key: 'volunteers', title: 'Volunteers', icon: '♧', copy: 'Review and update volunteers' },
];
const cards = [
  ['blogs', 'Blogs'], ['authors', 'Authors'], ['donations', 'Donations'], ['volunteers', 'Volunteers'],
] as const;

export default function DashboardScreen() {
  const { token, user, signOut } = useAuth();
  const [data, setData] = useState<DashboardData | null>(null);
  const [busy, setBusy] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState('');
  const load = useCallback(async (pull = false) => {
    if (!token) return;
    if (pull) setRefreshing(true); else setBusy(true);
    setError('');
    try { setData(await getModule<DashboardData>(token, 'dashboard')); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not load dashboard.'); }
    finally { setBusy(false); setRefreshing(false); }
  }, [token]);
  // This effect intentionally starts the initial dashboard API request.
  // eslint-disable-next-line react-hooks/set-state-in-effect
  useEffect(() => { void load(); }, [load]);

  const logout = async () => { await signOut(); router.replace('/login'); };
  const name = data?.user?.name ?? user?.name ?? 'Admin';
  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScrollView contentContainerStyle={styles.content} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => load(true)} tintColor="#176B50" />}>
        <View style={styles.header}>
          <View style={styles.brand}><View style={styles.brandMark}><Image source={require('../../../assets/images/pradeep-sarang-portrait.png')} style={styles.brandPortrait} resizeMode="contain" accessibilityLabel="Pradeep Sarang" /></View><View><Text style={styles.kicker}>PRADEEP SARANG</Text><Text style={styles.brandTitle}>Admin workspace</Text></View></View>
          <Pressable onPress={logout} accessibilityRole="button" style={styles.logout}><Text style={styles.logoutText}>Log out</Text></Pressable>
        </View>
        <View style={styles.welcome}>
          <View><Text style={styles.greeting}>Good to see you,</Text><Text style={styles.name}>{name}</Text><Text style={styles.role}>{(user?.role ?? 'admin').replace('_', ' ').toUpperCase()}</Text></View>
          <View style={styles.welcomeBadge}><Text style={styles.badgeMark}>✓</Text></View>
        </View>
        <View style={styles.sectionLine}><Text style={styles.sectionTitle}>Overview</Text><Text style={styles.updated}>Live from website</Text></View>
        {busy && !data ? <View style={styles.loading}><ActivityIndicator color="#176B50" /><Text style={styles.loadingText}>Loading dashboard…</Text></View> : null}
        {error ? <View style={styles.errorBox}><Text style={styles.errorText}>{error}</Text><Pressable onPress={() => load()}><Text style={styles.retry}>Try again</Text></Pressable></View> : null}
        {data ? <View style={styles.metrics}>{cards.map(([key, label]) => <View key={key} style={styles.metric}><Text style={styles.metricNumber}>{Number(data.metrics[key] ?? 0).toLocaleString()}</Text><Text style={styles.metricLabel}>{label}</Text></View>)}</View> : null}
        <View style={styles.sectionLine}><Text style={styles.sectionTitle}>Admin modules</Text><Text style={styles.updated}>{modules.length} modules</Text></View>
        <View style={styles.moduleGrid}>{modules.map((item) => <Pressable key={item.key} onPress={() => router.push({ pathname: '/modules/[module]', params: { module: item.key } })} style={({ pressed }) => [styles.moduleCard, pressed && styles.pressed]}>
          <View style={styles.moduleIcon}><Text style={styles.moduleGlyph}>{item.icon}</Text></View><Text style={styles.moduleTitle}>{item.title}</Text><Text style={styles.moduleCopy}>{item.copy}</Text><Text style={styles.open}>Open module <Text style={styles.arrow}>›</Text></Text>
        </Pressable>)}</View>
        <Text style={styles.footer}>Secure admin access · Pradeep Sarang</Text>
      </ScrollView>
    </SafeAreaView>
  );
}
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#F5F7F5' }, content: { padding: 20, paddingBottom: 34, maxWidth: 880, width: '100%', alignSelf: 'center' },
  header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 24 }, brand: { flexDirection: 'row', alignItems: 'center', gap: 11 }, brandMark: { height: 43, width: 43, borderRadius: 14, overflow: 'hidden', backgroundColor: '#176B50', alignItems: 'center', justifyContent: 'center' }, brandPortrait: { width: 43, height: 43 }, kicker: { color: '#728178', fontSize: 9, fontWeight: '800', letterSpacing: 1.6 }, brandTitle: { color: '#183E32', fontSize: 16, fontWeight: '800', marginTop: 2 }, logout: { paddingVertical: 9, paddingHorizontal: 13, borderRadius: 12, backgroundColor: '#fff', borderColor: '#E1E8E3', borderWidth: 1 }, logoutText: { color: '#40594C', fontWeight: '700', fontSize: 12 },
  welcome: { borderRadius: 24, padding: 22, backgroundColor: '#173F32', flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }, greeting: { color: '#C0D4C8', fontSize: 13, fontWeight: '600' }, name: { color: '#fff', fontSize: 25, fontWeight: '800', marginTop: 4 }, role: { marginTop: 8, color: '#B6D3C2', letterSpacing: 1.3, fontSize: 10, fontWeight: '800' }, welcomeBadge: { height: 48, width: 48, borderRadius: 16, backgroundColor: '#ffffff1c', alignItems: 'center', justifyContent: 'center' }, badgeMark: { fontSize: 24, color: '#C5E9D4', fontWeight: '700' },
  sectionLine: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 26, marginBottom: 12 }, sectionTitle: { color: '#1D3D30', fontWeight: '800', fontSize: 17 }, updated: { color: '#7A8980', fontSize: 11, fontWeight: '600' }, metrics: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 }, metric: { flexGrow: 1, flexBasis: '44%', padding: 15, backgroundColor: '#fff', borderRadius: 16, borderColor: '#E7ECE8', borderWidth: 1 }, metricNumber: { fontSize: 22, fontWeight: '800', color: '#176B50' }, metricLabel: { marginTop: 4, color: '#728078', fontSize: 12, fontWeight: '600' },
  moduleGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 11 }, moduleCard: { flexGrow: 1, flexBasis: '46%', minWidth: 150, padding: 15, borderRadius: 18, backgroundColor: '#fff', borderWidth: 1, borderColor: '#E7ECE8' }, moduleIcon: { width: 39, height: 39, borderRadius: 13, backgroundColor: '#EAF4EE', alignItems: 'center', justifyContent: 'center', marginBottom: 12 }, moduleGlyph: { fontSize: 20, color: '#176B50' }, moduleTitle: { color: '#193D31', fontWeight: '800', fontSize: 14 }, moduleCopy: { color: '#77847D', fontSize: 11, lineHeight: 16, marginTop: 5, minHeight: 32 }, open: { color: '#176B50', fontSize: 11, fontWeight: '800', marginTop: 12 }, arrow: { fontSize: 18 }, pressed: { opacity: .75, transform: [{ scale: .99 }] },
  footer: { marginTop: 26, color: '#9AA59D', textAlign: 'center', fontSize: 11 }, loading: { padding: 22, alignItems: 'center', gap: 9 }, loadingText: { color: '#6F7F75', fontSize: 12 }, errorBox: { padding: 16, borderRadius: 14, backgroundColor: '#FEF3F2', marginVertical: 10 }, errorText: { color: '#9A2F27', fontSize: 13 }, retry: { color: '#176B50', fontWeight: '800', marginTop: 8 },
});
