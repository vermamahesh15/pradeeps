import { router, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { ActivityIndicator, Alert, KeyboardAvoidingView, Platform, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useAuth } from '../../context/AuthContext';
import { getModule, postAction } from '../../lib/api';

type Item = Record<string, unknown>;
type Field = { key: string; label: string; multiline?: boolean; secure?: boolean; keyboard?: 'email-address' | 'numeric' | 'url' };
type ModuleDefinition = { title: string; description: string; createAction?: string; updateAction?: string; deleteAction?: string; fields: Field[]; titleKey: string; subtitleKeys: string[] };
const definitions: Record<string, ModuleDefinition> = {
  authors: { title: 'Authors & writers', description: 'Manage author profiles and admin accounts.', createAction: 'save_author', updateAction: 'save_author', deleteAction: 'delete_author', titleKey: 'name', subtitleKeys: ['email', 'role', 'status'], fields: [{ key: 'name', label: 'Full name' }, { key: 'email', label: 'Email address', keyboard: 'email-address' }, { key: 'password', label: 'Password · leave blank to keep current', secure: true }, { key: 'role', label: 'Role · author, admin, or super_admin' }, { key: 'status', label: 'Status · active or inactive' }, { key: 'designation', label: 'Designation' }, { key: 'location', label: 'Location' }, { key: 'section_badge', label: 'Profile badge' }, { key: 'biography', label: 'Biography', multiline: true }, { key: 'inspiring_quote', label: 'Featured quote', multiline: true }, { key: 'stat_badges', label: 'Profile stats / badges' }, { key: 'facebook_link', label: 'Facebook URL', keyboard: 'url' }, { key: 'twitter_link', label: 'Twitter / X URL', keyboard: 'url' }, { key: 'linkedin_link', label: 'LinkedIn URL', keyboard: 'url' }, { key: 'whatsapp_link', label: 'WhatsApp URL', keyboard: 'url' }, { key: 'youtube_link', label: 'YouTube URL', keyboard: 'url' }, { key: 'instagram_link', label: 'Instagram URL', keyboard: 'url' }] },
  blogs: { title: 'Blogs', description: 'Create, update and publish blog posts.', createAction: 'save_blog', updateAction: 'save_blog', deleteAction: 'delete_blog', titleKey: 'title', subtitleKeys: ['status', 'category_name', 'author'], fields: [{ key: 'title', label: 'Title' }, { key: 'en_title', label: 'English title' }, { key: 'slug', label: 'Slug' }, { key: 'category_id', label: 'Category ID', keyboard: 'numeric' }, { key: 'status', label: 'Status · draft, pending, published, rejected' }, { key: 'excerpt', label: 'Summary', multiline: true }, { key: 'content', label: 'Article content', multiline: true }, { key: 'featured_image', label: 'Featured image path or URL' }, { key: 'banner_image', label: 'Banner image path or URL' }, { key: 'is_doha_book', label: 'Doha book · enter 1 for yes' }, { key: 'seo_title', label: 'SEO title' }, { key: 'meta_description', label: 'Meta description', multiline: true }, { key: 'meta_keywords', label: 'Meta keywords' }, { key: 'canonical_url', label: 'Canonical URL', keyboard: 'url' }, { key: 'og_image', label: 'Social share image path or URL' }, { key: 'published_at', label: 'Publish date and time' }] },
  categories: { title: 'Categories', description: 'Organize blog posts into categories.', createAction: 'save_category', updateAction: 'save_category', deleteAction: 'delete_category', titleKey: 'name', subtitleKeys: ['slug'], fields: [{ key: 'name', label: 'Category name' }, { key: 'slug', label: 'Slug' }] },
  donations: { title: 'Donations', description: 'Review contributions and update payment status.', titleKey: 'full_name', subtitleKeys: ['receipt_no', 'amount', 'mobile'], fields: [] },
  gallery: { title: 'Gallery bank', description: 'Manage the images shown in the gallery bank.', createAction: 'save_gallery', deleteAction: 'delete_gallery', titleKey: 'title', subtitleKeys: ['image', 'created_at'], fields: [{ key: 'title', label: 'Title' }, { key: 'image', label: 'Image path or URL' }] },
  newspaper: { title: 'Newspaper cuttings', description: 'Manage press coverage and newspaper images.', createAction: 'save_newspaper', deleteAction: 'delete_newspaper', titleKey: 'title', subtitleKeys: ['image', 'created_at'], fields: [{ key: 'title', label: 'Title' }, { key: 'image', label: 'Image path or URL' }] },
  green_gang_stickers: { title: 'Green Gang stickers', description: 'Manage sticker artwork, order and availability.', createAction: 'save_sticker', updateAction: 'save_sticker', deleteAction: 'delete_sticker', titleKey: 'title', subtitleKeys: ['tagline', 'status'], fields: [{ key: 'title', label: 'Title' }, { key: 'tagline', label: 'Tagline' }, { key: 'image', label: 'Image path or URL' }, { key: 'sort_order', label: 'Display order', keyboard: 'numeric' }, { key: 'status', label: 'Status · active or inactive' }] },
  volunteers: { title: 'Volunteers', description: 'Find volunteer records, edit member details and update membership status.', updateAction: 'save_volunteer', deleteAction: 'delete_volunteer', titleKey: 'full_name', subtitleKeys: ['volunteer_id', 'phone', 'email'], fields: [{ key: 'full_name', label: 'Full name' }, { key: 'father_name', label: 'Father name' }, { key: 'email', label: 'Email address', keyboard: 'email-address' }, { key: 'phone', label: 'Phone' }, { key: 'gender', label: 'Gender · Male, Female, Other' }, { key: 'dob', label: 'Date of birth · YYYY-MM-DD' }, { key: 'state', label: 'State' }, { key: 'district', label: 'District' }, { key: 'pincode', label: 'Pincode' }, { key: 'occupation', label: 'Occupation' }, { key: 'status', label: 'Status · Active, Inactive, Pending' }] },
};
const donationSettingsFields: Field[] = [{ key: 'org_name', label: 'Organization name' }, { key: 'account_name', label: 'Account holder name' }, { key: 'bank_name', label: 'Bank name' }, { key: 'account_number', label: 'Account number' }, { key: 'ifsc', label: 'IFSC' }, { key: 'upi_id', label: 'UPI ID' }, { key: 'phone', label: 'Contact phone' }, { key: 'email', label: 'Contact email', keyboard: 'email-address' }, { key: 'qr_code', label: 'QR code image path or URL' }, { key: 'thank_you_msg', label: 'Thank you message', multiline: true }];
const stringify = (value: unknown) => value == null ? '' : String(value);

export default function ModuleScreen() {
  const { module: rawModule } = useLocalSearchParams<{ module: string }>();
  const module = Array.isArray(rawModule) ? rawModule[0] : rawModule;
  const definition = module ? definitions[module] : undefined;
  const { token } = useAuth();
  const [items, setItems] = useState<Item[]>([]);
  const [settings, setSettings] = useState<Item>({});
  const [draft, setDraft] = useState<Item>({});
  const [editing, setEditing] = useState(false);
  const [showSettings, setShowSettings] = useState(false);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [query, setQuery] = useState('');

  const load = useCallback(async (pull = false) => {
    if (!module || !token) return;
    if (pull) setRefreshing(true); else setLoading(true);
    setError('');
    try {
      const params = query.trim() ? `q=${encodeURIComponent(query.trim())}` : '';
      const result = await getModule<{ ok: true; items?: Item[]; settings?: Item }>(token, module, params);
      setItems(result.items ?? []);
      if (result.settings) setSettings(result.settings);
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not load this module.'); }
    finally { setLoading(false); setRefreshing(false); }
  }, [module, token, query]);
  // This effect intentionally starts the initial module API request.
  // eslint-disable-next-line react-hooks/set-state-in-effect
  useEffect(() => { void load(); }, [load]);

  const beginCreate = () => { const seed: Item = module === 'authors' ? { role: 'author', status: 'active' } : module === 'blogs' ? { status: 'draft' } : module === 'green_gang_stickers' ? { status: 'active', sort_order: 0 } : {}; setDraft(seed); setEditing(true); setShowSettings(false); };
  const beginEdit = (item: Item) => { setDraft({ ...item, password: '' }); setEditing(true); setShowSettings(false); };
  const cancelForm = () => { setEditing(false); setDraft({}); };

  const save = async () => {
    if (!token || !definition) return;
    setSaving(true); setError('');
    const action = (draft.id ? definition.updateAction : definition.createAction);
    if (!action) return;
    try {
      await postAction(token, action, { ...draft, id: Number(draft.id ?? 0) });
      cancelForm(); await load();
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not save changes.'); }
    finally { setSaving(false); }
  };

  const remove = (item: Item) => {
    if (!token || !definition?.deleteAction) return;
    Alert.alert('Delete this item?', `“${stringify(item[definition.titleKey]) || 'Selected item'}” will be deleted.`, [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Delete', style: 'destructive', onPress: async () => { try { await postAction(token, definition.deleteAction!, { id: Number(item.id) }); await load(); } catch (e) { setError(e instanceof Error ? e.message : 'Could not delete this item.'); } } },
    ]);
  };

  const setDonationStatus = async (item: Item, status: string) => {
    if (!token) return;
    try { await postAction(token, 'update_donation_status', { id: Number(item.id), status }); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not update donation.'); }
  };
  const setVolunteerStatus = async (item: Item, status: string) => {
    if (!token) return;
    try { await postAction(token, 'update_volunteer', { id: Number(item.id), status }); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not update volunteer.'); }
  };
  const saveSettings = async () => {
    if (!token) return;
    setSaving(true);
    try { await postAction(token, 'update_donation_settings', settings); setShowSettings(false); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not update donation settings.'); }
    finally { setSaving(false); }
  };
  const filtered = useMemo(() => {
    const needle = query.trim().toLowerCase();
    if (!needle || module === 'authors' || module === 'volunteers') return items;
    return items.filter(item => JSON.stringify(item).toLowerCase().includes(needle));
  }, [items, module, query]);

  if (!definition) return <SafeAreaView style={styles.safe}><View style={styles.invalid}><Text style={styles.title}>Module not found</Text><Pressable onPress={() => router.back()}><Text style={styles.backLink}>Return to dashboard</Text></Pressable></View></SafeAreaView>;
  const canCreate = Boolean(definition.createAction);

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <KeyboardAvoidingView style={styles.safe} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={styles.header}>
          <Pressable onPress={() => router.back()} style={styles.back} accessibilityLabel="Back to dashboard"><Text style={styles.backGlyph}>‹</Text></Pressable>
          <View style={styles.headerCopy}><Text style={styles.kicker}>ADMIN MODULE</Text><Text style={styles.title}>{definition.title}</Text></View>
          {canCreate && !editing && !showSettings ? <Pressable onPress={beginCreate} style={styles.add}><Text style={styles.addText}>＋ Add</Text></Pressable> : null}
        </View>
        <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.content} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => load(true)} tintColor="#176B50" />}>
          <Text style={styles.description}>{definition.description}</Text>
          {module === 'donations' && !editing && !showSettings ? <Pressable onPress={() => setShowSettings(true)} style={styles.settingsButton}><Text style={styles.settingsGlyph}>⚙</Text><View style={{ flex: 1 }}><Text style={styles.settingsTitle}>Donation settings</Text><Text style={styles.settingsCopy}>Bank, UPI and receipt details</Text></View><Text style={styles.chevron}>›</Text></Pressable> : null}
          {module !== 'donations' && module !== 'volunteers' && !editing && !showSettings ? <TextInput value={query} onChangeText={setQuery} placeholder="Search records" placeholderTextColor="#94A099" style={styles.search} returnKeyType="search" /> : null}
          {error ? <View style={styles.errorBox}><Text style={styles.errorText}>{error}</Text><Pressable onPress={() => load()}><Text style={styles.retry}>Retry</Text></Pressable></View> : null}
          {editing ? <View style={styles.formCard}>
            <Text style={styles.formTitle}>{draft.id ? 'Edit record' : 'New record'}</Text>
            {definition.fields.map(field => <View key={field.key} style={styles.fieldWrap}>
              <Text style={styles.label}>{field.label}</Text><TextInput value={stringify(draft[field.key])} onChangeText={value => setDraft(current => ({ ...current, [field.key]: value }))} secureTextEntry={field.secure} keyboardType={field.keyboard ?? 'default'} autoCapitalize={field.keyboard === 'email-address' ? 'none' : 'sentences'} multiline={field.multiline} textAlignVertical={field.multiline ? 'top' : 'center'} style={[styles.input, field.multiline && styles.multiline]} />
            </View>)}
            <View style={styles.formActions}><Pressable onPress={cancelForm} style={styles.cancel}><Text style={styles.cancelText}>Cancel</Text></Pressable><Pressable onPress={save} disabled={saving} style={[styles.save, saving && { opacity: .65 }]}>{saving ? <ActivityIndicator color="#fff" /> : <Text style={styles.saveText}>Save changes</Text>}</Pressable></View>
          </View> : null}
          {showSettings ? <View style={styles.formCard}>
            <Text style={styles.formTitle}>Donation settings</Text>
            {donationSettingsFields.map(field => <View key={field.key} style={styles.fieldWrap}><Text style={styles.label}>{field.label}</Text><TextInput value={stringify(settings[field.key])} onChangeText={value => setSettings(current => ({ ...current, [field.key]: value }))} keyboardType={field.keyboard ?? 'default'} multiline={field.multiline} textAlignVertical={field.multiline ? 'top' : 'center'} style={[styles.input, field.multiline && styles.multiline]} /></View>)}
            <View style={styles.formActions}><Pressable onPress={() => setShowSettings(false)} style={styles.cancel}><Text style={styles.cancelText}>Cancel</Text></Pressable><Pressable onPress={saveSettings} disabled={saving} style={styles.save}>{saving ? <ActivityIndicator color="#fff" /> : <Text style={styles.saveText}>Save settings</Text>}</Pressable></View>
          </View> : null}
          {loading && items.length === 0 ? <View style={styles.loading}><ActivityIndicator color="#176B50" /><Text style={styles.loadingText}>Loading {definition.title.toLowerCase()}…</Text></View> : null}
          {!loading && !editing && !showSettings && filtered.length === 0 ? <View style={styles.empty}><Text style={styles.emptyIcon}>⌕</Text><Text style={styles.emptyTitle}>Nothing here yet</Text><Text style={styles.emptyCopy}>{query ? 'Try another search.' : 'Pull down to refresh the list.'}</Text>{canCreate ? <Pressable onPress={beginCreate} style={styles.emptyButton}><Text style={styles.emptyButtonText}>Add the first record</Text></Pressable> : null}</View> : null}
          {!editing && !showSettings && filtered.map((item, index) => {
            const title = stringify(item[definition.titleKey]) || 'Untitled record';
            const subtitle = definition.subtitleKeys.map(key => stringify(item[key])).filter(Boolean).slice(0, 3).join('  ·  ');
            return <View style={styles.item} key={stringify(item.id) || `${module}-${index}`}>
              <View style={styles.itemTop}><View style={styles.itemMark}><Text style={styles.itemMarkText}>{title.trim().slice(0, 1).toUpperCase()}</Text></View><View style={styles.itemCopy}><Text style={styles.itemTitle} numberOfLines={2}>{title}</Text>{subtitle ? <Text style={styles.itemSub} numberOfLines={2}>{subtitle}</Text> : null}</View>{item.status ? <View style={[styles.status, String(item.status).toLowerCase() === 'published' || String(item.status).toLowerCase() === 'verified' || String(item.status).toLowerCase() === 'active' ? styles.statusGood : styles.statusNeutral]}><Text style={styles.statusText}>{stringify(item.status)}</Text></View> : null}</View>
              {module === 'donations' ? <View style={styles.quickActions}>{['pending', 'verified', 'rejected'].map(status => <Pressable key={status} onPress={() => setDonationStatus(item, status)} style={[styles.quickAction, String(item.status) === status && styles.quickActionActive]}><Text style={[styles.quickText, String(item.status) === status && styles.quickTextActive]}>{status}</Text></Pressable>)}</View> : null}
              {module === 'volunteers' ? <View style={styles.quickActions}>{['Pending', 'Active', 'Inactive'].map(status => <Pressable key={status} onPress={() => setVolunteerStatus(item, status)} style={[styles.quickAction, String(item.status) === status && styles.quickActionActive]}><Text style={[styles.quickText, String(item.status) === status && styles.quickTextActive]}>{status}</Text></Pressable>)}</View> : null}
              {module !== 'donations' ? <View style={styles.itemActions}>{definition.updateAction ? <Pressable onPress={() => beginEdit(item)} style={styles.actionButton}><Text style={styles.actionText}>Edit</Text></Pressable> : null}{definition.deleteAction ? <Pressable onPress={() => remove(item)} style={[styles.actionButton, styles.deleteAction]}><Text style={styles.deleteText}>Delete</Text></Pressable> : null}</View> : null}
            </View>;
          })}
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#F5F7F5' }, header: { paddingHorizontal: 17, paddingVertical: 11, flexDirection: 'row', alignItems: 'center', gap: 11, borderBottomColor: '#E8ECE9', borderBottomWidth: 1, backgroundColor: '#F9FAF9' }, back: { width: 39, height: 39, borderRadius: 13, alignItems: 'center', justifyContent: 'center', backgroundColor: '#EAF1EC' }, backGlyph: { color: '#176B50', fontSize: 32, lineHeight: 34, marginTop: -3 }, headerCopy: { flex: 1 }, kicker: { color: '#809087', fontSize: 9, fontWeight: '800', letterSpacing: 1.5 }, title: { color: '#183E32', fontWeight: '800', fontSize: 18, marginTop: 2 }, add: { paddingVertical: 10, paddingHorizontal: 13, backgroundColor: '#176B50', borderRadius: 12 }, addText: { color: '#fff', fontWeight: '800', fontSize: 12 }, content: { padding: 17, paddingBottom: 30, maxWidth: 820, width: '100%', alignSelf: 'center' }, description: { color: '#718077', fontSize: 13, lineHeight: 19, marginBottom: 15 }, settingsButton: { backgroundColor: '#EAF4EE', borderRadius: 16, padding: 14, flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 14 }, settingsGlyph: { color: '#176B50', fontSize: 21 }, settingsTitle: { color: '#1D4938', fontSize: 13, fontWeight: '800' }, settingsCopy: { color: '#6E8276', fontSize: 11, marginTop: 3 }, chevron: { color: '#176B50', fontSize: 25 }, search: { height: 46, borderRadius: 13, borderWidth: 1, borderColor: '#DEE6E0', paddingHorizontal: 14, backgroundColor: '#fff', color: '#253C30', marginBottom: 13 },
  item: { backgroundColor: '#fff', borderRadius: 17, borderColor: '#E7ECE8', borderWidth: 1, padding: 14, marginBottom: 10 }, itemTop: { flexDirection: 'row', alignItems: 'center', gap: 10 }, itemMark: { width: 39, height: 39, borderRadius: 13, backgroundColor: '#EAF4EE', alignItems: 'center', justifyContent: 'center' }, itemMarkText: { color: '#176B50', fontWeight: '800', fontSize: 16 }, itemCopy: { flex: 1, minWidth: 0 }, itemTitle: { color: '#203C30', fontWeight: '800', fontSize: 14 }, itemSub: { color: '#7A8980', fontSize: 11, marginTop: 3 }, status: { paddingVertical: 5, paddingHorizontal: 8, borderRadius: 9 }, statusGood: { backgroundColor: '#E9F6ED' }, statusNeutral: { backgroundColor: '#F1F3F1' }, statusText: { color: '#537060', fontSize: 9, fontWeight: '800', textTransform: 'capitalize' }, itemActions: { flexDirection: 'row', justifyContent: 'flex-end', gap: 8, marginTop: 12, paddingTop: 10, borderTopColor: '#EFF2EF', borderTopWidth: 1 }, actionButton: { borderRadius: 10, paddingVertical: 8, paddingHorizontal: 12, backgroundColor: '#EFF5F1' }, actionText: { color: '#176B50', fontSize: 11, fontWeight: '800' }, deleteAction: { backgroundColor: '#FFF1EF' }, deleteText: { color: '#B5473C', fontSize: 11, fontWeight: '800' }, quickActions: { flexDirection: 'row', gap: 7, marginTop: 12 }, quickAction: { flex: 1, alignItems: 'center', paddingVertical: 8, borderRadius: 10, backgroundColor: '#F2F4F2' }, quickActionActive: { backgroundColor: '#DFF1E7' }, quickText: { color: '#77847D', fontSize: 10, textTransform: 'capitalize', fontWeight: '700' }, quickTextActive: { color: '#176B50' },
  formCard: { backgroundColor: '#fff', borderColor: '#E4EAE5', borderWidth: 1, borderRadius: 19, padding: 16, marginBottom: 14 }, formTitle: { color: '#1C4133', fontSize: 18, fontWeight: '800', marginBottom: 14 }, fieldWrap: { marginBottom: 12 }, label: { color: '#405A4B', fontSize: 11, fontWeight: '700', marginBottom: 6 }, input: { minHeight: 45, borderRadius: 11, borderWidth: 1, borderColor: '#DEE6E0', paddingHorizontal: 12, paddingVertical: 10, color: '#243B2F', backgroundColor: '#FBFCFB', fontSize: 13 }, multiline: { minHeight: 92 }, formActions: { flexDirection: 'row', gap: 9, marginTop: 6 }, cancel: { flex: 1, height: 46, borderRadius: 12, borderWidth: 1, borderColor: '#DEE6E0', alignItems: 'center', justifyContent: 'center' }, cancelText: { color: '#53685B', fontWeight: '800', fontSize: 12 }, save: { flex: 1.3, height: 46, borderRadius: 12, backgroundColor: '#176B50', alignItems: 'center', justifyContent: 'center' }, saveText: { color: '#fff', fontWeight: '800', fontSize: 12 },
  loading: { padding: 30, alignItems: 'center', gap: 10 }, loadingText: { color: '#728077', fontSize: 12 }, empty: { backgroundColor: '#fff', borderRadius: 20, borderColor: '#E7ECE8', borderWidth: 1, padding: 23, alignItems: 'center', marginTop: 5 }, emptyIcon: { color: '#6B9A7F', fontSize: 34 }, emptyTitle: { color: '#224234', fontWeight: '800', fontSize: 16, marginTop: 6 }, emptyCopy: { color: '#78867D', fontSize: 12, marginTop: 4 }, emptyButton: { marginTop: 14, borderRadius: 11, backgroundColor: '#176B50', paddingVertical: 10, paddingHorizontal: 14 }, emptyButtonText: { color: '#fff', fontSize: 11, fontWeight: '800' }, errorBox: { padding: 13, borderRadius: 13, backgroundColor: '#FEF3F2', marginBottom: 12 }, errorText: { color: '#9A2F27', fontSize: 12 }, retry: { color: '#176B50', fontWeight: '800', marginTop: 6 }, invalid: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 12 }, backLink: { color: '#176B50', fontWeight: '800' },
});
